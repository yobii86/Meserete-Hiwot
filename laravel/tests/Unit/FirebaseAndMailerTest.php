<?php

namespace Tests\Unit;

use App\Mz\Notifications\Fcm;
use App\Mz\Notifications\Mailer;
use App\Mz\Notifications\Notifications;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\RawMessage;
use Tests\TestCase;

class FirebaseAndMailerTest extends TestCase
{
    private string $privateKeyPem = '';

    protected function setUp(): void
    {
        parent::setUp();
        Fcm::reset();
        Mailer::reset();
        Cache::flush();

        // Generate an ephemeral RSA key pair for testing JWT signing without static secrets.
        $res = @openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        if ($res !== false) {
            openssl_pkey_export($res, $pem);
            $this->privateKeyPem = (string) $pem;
        } else {
            // Windows/XAMPP PHP without OPENSSL_CONF needs an explicit minimal config file.
            $tmpConf = tempnam(sys_get_temp_dir(), 'ossl');
            if ($tmpConf !== false) {
                file_put_contents($tmpConf, "[req]\ndistinguished_name=dn\n[dn]\n");
                $res = @openssl_pkey_new(['config' => $tmpConf, 'private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
                if ($res !== false) {
                    openssl_pkey_export($res, $pem, null, ['config' => $tmpConf]);
                    $this->privateKeyPem = (string) $pem;
                }
                @unlink($tmpConf);
            }
        }
        $this->assertNotSame('', $this->privateKeyPem, 'OpenSSL test RSA key generation failed');
    }

    protected function tearDown(): void
    {
        Fcm::reset();
        Mailer::reset();
        parent::tearDown();
    }

    private function setUpNotificationSchema(): void
    {
        if (! Schema::hasTable('users')) {
            Schema::create('users', function ($table) {
                $table->id();
                $table->string('full_name')->nullable();
                $table->string('email')->nullable();
                $table->string('phone')->nullable();
                $table->string('status')->default('active');
                $table->unsignedInteger('role_id')->default(3);
                $table->softDeletes();
                $table->timestamps();
            });
        }
        if (! Schema::hasTable('user_preferences')) {
            Schema::create('user_preferences', function ($table) {
                $table->unsignedBigInteger('user_id')->primary();
                $table->boolean('notifications_enabled')->default(true);
                $table->text('notification_topics')->nullable();
            });
        }
        if (! Schema::hasTable('fcm_tokens')) {
            Schema::create('fcm_tokens', function ($table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->string('token', 255)->unique();
                $table->string('device_id', 128)->nullable();
                $table->string('platform', 20)->default('android');
                $table->dateTime('last_seen_at')->nullable();
                $table->dateTime('invalidated_at')->nullable();
                $table->dateTime('created_at')->nullable();
            });
        }
        if (! Schema::hasTable('notifications')) {
            Schema::create('notifications', function ($table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->string('type', 40);
                $table->string('topic', 20)->nullable();
                $table->string('title', 255);
                $table->text('body');
                $table->string('entity_type', 40)->nullable();
                $table->unsignedBigInteger('entity_id')->nullable();
                $table->text('data')->nullable();
                $table->unsignedBigInteger('broadcast_id')->nullable();
                $table->unsignedBigInteger('resent_from_id')->nullable();
                $table->unsignedBigInteger('sent_by')->nullable();
                $table->string('dedupe_key', 150)->nullable()->unique();
                $table->string('delivery_status', 20)->default('pending');
                $table->dateTime('sent_at')->nullable();
                $table->string('email_status', 20)->default('none');
                $table->dateTime('emailed_at')->nullable();
                $table->dateTime('read_at')->nullable();
                $table->dateTime('created_at')->nullable();
            });
        }
        if (! Schema::hasTable('scheduled_notifications')) {
            Schema::create('scheduled_notifications', function ($table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->dateTime('due_at');
                $table->string('status', 20)->default('pending');
            });
        }
        if (! Schema::hasTable('job_runs')) {
            Schema::create('job_runs', function ($table) {
                $table->string('name', 64)->primary();
                $table->dateTime('last_run_at')->nullable();
                $table->date('last_day')->nullable();
                $table->text('last_result')->nullable();
            });
        }
    }

    public function test_fcm_empty_batch_makes_no_http_calls(): void
    {
        Http::fake();
        config(['mz.firebase' => [
            'project_id' => 'mezmur-zelideta',
            'client_email' => 'svc@mezmur-zelideta.iam.gserviceaccount.com',
            'private_key' => $this->privateKeyPem,
        ]]);

        $this->assertSame([], Fcm::sendBatch([]));
        Http::assertNothingSent();
    }

    public function test_fcm_batch_sends_v1_payload_handles_dead_tokens_and_401_cache_reset(): void
    {
        if ($this->privateKeyPem === '') {
            $this->markTestSkipped('OpenSSL RSA key generation unavailable');
        }

        config(['mz.firebase' => [
            'project_id' => 'mezmur-zelideta',
            'client_email' => 'svc@mezmur-zelideta.iam.gserviceaccount.com',
            'private_key' => $this->privateKeyPem,
        ]]);

        $tokenCalls = 0;
        Http::fake([
            'https://oauth2.googleapis.com/token' => function () use (&$tokenCalls) {
                $tokenCalls++;
                return Http::response(['access_token' => 'oauth-tok-' . $tokenCalls, 'expires_in' => 3600], 200);
            },
            'https://fcm.googleapis.com/v1/projects/mezmur-zelideta/messages:send' => function ($request) {
                $body = json_decode($request->body(), true);
                $tok = $body['message']['token'] ?? '';
                if ($tok === 'tok-ok') {
                    return Http::response(['name' => 'projects/mezmur-zelideta/messages/1'], 200);
                }
                if ($tok === 'tok-dead') {
                    return Http::response([
                        'error' => [
                            'code' => 404,
                            'status' => 'NOT_FOUND',
                            'message' => 'Requested entity was not found.',
                            'details' => [['errorCode' => 'UNREGISTERED']],
                        ],
                    ], 404);
                }
                if ($tok === 'tok-bad-payload') {
                    return Http::response([
                        'error' => [
                            'code' => 400,
                            'status' => 'INVALID_ARGUMENT',
                            'message' => 'Invalid value at message.android.notification',
                            'details' => [['errorCode' => 'INVALID_ARGUMENT']],
                        ],
                    ], 400);
                }
                return Http::response([
                    'error' => ['code' => 401, 'status' => 'UNAUTHENTICATED', 'message' => 'Expired'],
                ], 401);
            },
        ]);

        $res = Fcm::sendBatch([
            [
                'token' => 'tok-ok',
                'title' => 'የዕለቱ ስንክሳር',
                'body' => 'መታሰቢያ',
                'data' => [
                    'notification_id' => 42,
                    'channel' => 'sinksar',
                    'flag' => true,
                    'meta' => ['k' => 'v'],
                ],
            ],
            ['token' => 'tok-dead', 'title' => 'T', 'body' => 'B', 'data' => []],
            ['token' => 'tok-bad-payload', 'title' => 'T', 'body' => 'B', 'data' => []],
            ['token' => 'tok-401', 'title' => 'T', 'body' => 'B', 'data' => []],
        ]);

        $this->assertTrue($res[0]['ok']);
        $this->assertFalse($res[0]['dead']);

        $this->assertFalse($res[1]['ok']);
        $this->assertTrue($res[1]['dead']);
        $this->assertSame('UNREGISTERED', $res[1]['error']);

        // Non-token INVALID_ARGUMENT must NOT invalidate the device token
        $this->assertFalse($res[2]['ok']);
        $this->assertFalse($res[2]['dead']);

        // 401 should clear cached token so the next send refreshes it
        $this->assertFalse($res[3]['ok']);
        Fcm::sendBatch([['token' => 'tok-ok', 'title' => 'T', 'body' => 'B', 'data' => []]]);
        $this->assertSame(2, $tokenCalls);
    }

    public function test_notifications_dispatch_sinksar_channel_and_emails_via_mailer(): void
    {
        if ($this->privateKeyPem === '') {
            $this->markTestSkipped('OpenSSL RSA key generation unavailable');
        }
        $this->setUpNotificationSchema();

        config([
            'mz.firebase' => [
                'project_id' => 'mezmur-zelideta',
                'client_email' => 'svc@mezmur-zelideta.iam.gserviceaccount.com',
                'private_key' => $this->privateKeyPem,
            ],
            'mz.smtp' => [
                'host' => 'smtp.example.org',
                'port' => 465,
                'user' => 'noreply@example.org',
                'password' => 'secret',
                'from' => 'noreply@example.org',
                'from_name' => 'መሠረተ ሕይወት',
                'encryption' => 'ssl',
            ],
        ]);

        $sentMessages = [];
        Mailer::setTransportForTesting(new class($sentMessages) implements TransportInterface {
            public array $sent;
            public function __construct(array &$sent) { $this->sent = &$sent; }
            public function send(RawMessage $message, ?Envelope $envelope = null): ?SentMessage
            {
                $this->sent[] = $message;
                return null;
            }
            public function __toString(): string { return 'test://'; }
        });

        $capturedFcmPayloads = [];
        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response(['access_token' => 'tok', 'expires_in' => 3600], 200),
            'https://fcm.googleapis.com/v1/projects/mezmur-zelideta/messages:send' => function ($request) use (&$capturedFcmPayloads) {
                $capturedFcmPayloads[] = json_decode($request->body(), true);
                return Http::response(['name' => 'projects/mezmur-zelideta/messages/99'], 200);
            },
        ]);

        $uid = DB::table('users')->insertGetId([
            'full_name' => 'Abebe Kebede',
            'email' => 'abebe@example.org',
            'status' => 'active',
        ]);
        DB::table('fcm_tokens')->insert([
            'user_id' => $uid,
            'token' => 'device-token-12345678901234567890',
            'platform' => 'android',
        ]);

        Notifications::createForUsers([$uid], [
            'type' => 'sinksar',
            'title' => 'የዕለቱ ስንክሳር',
            'body' => 'ዛሬ የቅዱስ ጊዮርጊስ በዓል ነው',
            'entityType' => 'sinksar',
            'entityId' => 10,
            'email' => true,
        ]);

        $out = Notifications::dispatchPending();
        $this->assertSame(1, $out['processed']);
        $this->assertSame(1, $out['emails']['sent']);

        $this->assertCount(1, $capturedFcmPayloads);
        $this->assertSame('sinksar', $capturedFcmPayloads[0]['message']['android']['notification']['channel_id']);
        $this->assertSame('sinksar', $capturedFcmPayloads[0]['message']['data']['channel']);

        $this->assertCount(1, $sentMessages);
        /** @var Email $mail */
        $mail = $sentMessages[0];
        $this->assertStringContainsString('መሠረተ ሕይወት', $mail->getSubject());
        $this->assertSame('noreply@example.org', $mail->getFrom()[0]->getAddress());
        $this->assertSame('መሠረተ ሕይወት', $mail->getFrom()[0]->getName());
        $this->assertStringContainsString('ስንክሳር', (string) $mail->getHtmlBody());

        $row = DB::table('notifications')->first();
        $this->assertSame('sent', $row->delivery_status);
        $this->assertSame('sent', $row->email_status);
    }

    public function test_mailer_recovers_after_transport_failure_and_tracks_error(): void
    {
        config(['mz.smtp' => [
            'host' => 'smtp.example.org',
            'port' => 587,
            'user' => 'u',
            'password' => 'p',
            'from' => 'መሠረተ ሕይወት <noreply@example.org>',
            'from_name' => '',
            'encryption' => 'tls',
        ]]);

        $this->assertTrue(Mailer::configured());
        $addr = Mailer::fromAddress();
        $this->assertSame('noreply@example.org', $addr->getAddress());
        $this->assertSame('መሠረተ ሕይወት', $addr->getName());

        Mailer::setTransportForTesting(new class implements TransportInterface {
            public function send(RawMessage $message, ?Envelope $envelope = null): ?SentMessage
            {
                throw new TransportException('Connection refused');
            }
            public function __toString(): string { return 'fail://'; }
        });

        $ok = Mailer::send('user@example.org', 'Reset Code', '123456');
        $this->assertFalse($ok);
        $status = Mailer::status();
        $this->assertTrue($status['configured']);
        $this->assertSame('Connection refused', $status['error']);
    }

    public function test_notifications_health_includes_email_status_and_fcm_status(): void
    {
        $this->setUpNotificationSchema();
        config(['mz.smtp.host' => '', 'mz.smtp.from' => '']);

        $health = Notifications::health();
        $this->assertArrayHasKey('fcm', $health);
        $this->assertArrayHasKey('email_configured', $health);
        $this->assertArrayHasKey('email_status', $health);
        $this->assertFalse($health['email_configured']);
        $this->assertFalse($health['email_status']['configured']);
    }

    public function test_config_mz_supports_mail_fallback_and_firebase_credentials_json(): void
    {
        $credFile = tempnam(sys_get_temp_dir(), 'fbcred');
        $this->assertNotFalse($credFile);
        file_put_contents($credFile, json_encode([
            'project_id' => 'json-proj',
            'client_email' => 'json@json-proj.iam.gserviceaccount.com',
            'private_key' => $this->privateKeyPem,
        ]));

        $prev = [];
        $vars = [
            'FIREBASE_PROJECT_ID' => '',
            'FIREBASE_CLIENT_EMAIL' => '',
            'FIREBASE_PRIVATE_KEY' => '',
            'FIREBASE_CREDENTIALS' => $credFile,
            'SMTP_HOST' => '',
            'MAIL_MAILER' => 'smtp',
            'MAIL_HOST' => 'mail.mh.hersolan.pro',
            'MAIL_PORT' => '465',
            'MAIL_USERNAME' => 'noreply@mh.hersolan.pro',
            'MAIL_PASSWORD' => 'secret123',
            'MAIL_ENCRYPTION' => 'ssl',
            'MAIL_FROM_ADDRESS' => 'noreply@mh.hersolan.pro',
            'MAIL_FROM_NAME' => 'መሠረተ ሕይወት',
        ];
        foreach ($vars as $k => $v) {
            $prev[$k] = $_ENV[$k] ?? $_SERVER[$k] ?? null;
            putenv("$k=$v");
            $_ENV[$k] = $v;
            $_SERVER[$k] = $v;
        }
        try {
            $loaded = require base_path('config/mz.php');
            $this->assertSame('json-proj', $loaded['firebase']['project_id']);
            $this->assertSame('json@json-proj.iam.gserviceaccount.com', $loaded['firebase']['client_email']);
            $this->assertNotFalse(openssl_pkey_get_private($loaded['firebase']['private_key']));

            $this->assertSame('mail.mh.hersolan.pro', $loaded['smtp']['host']);
            $this->assertSame(465, $loaded['smtp']['port']);
            $this->assertSame('noreply@mh.hersolan.pro', $loaded['smtp']['user']);
            $this->assertSame('secret123', $loaded['smtp']['password']);
            $this->assertSame('noreply@mh.hersolan.pro', $loaded['smtp']['from']);
            $this->assertSame('መሠረተ ሕይወት', $loaded['smtp']['from_name']);
            $this->assertSame('ssl', $loaded['smtp']['encryption']);
        } finally {
            foreach ($prev as $k => $old) {
                if ($old === null) {
                    putenv($k);
                    unset($_ENV[$k], $_SERVER[$k]);
                } else {
                    putenv("$k=$old");
                    $_ENV[$k] = $old;
                    $_SERVER[$k] = $old;
                }
            }
            @unlink($credFile);
        }
    }
}
