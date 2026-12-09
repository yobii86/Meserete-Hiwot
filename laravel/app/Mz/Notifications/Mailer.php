<?php

namespace App\Mz\Notifications;

use App\Mz\Support\Dates;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Mailer\Mailer as SymfonyMailer;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Symfony\Component\Mailer\Transport\Smtp\Stream\SocketStream;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

/**
 * Email through the SMTP server of the environment (SMTP_* or MAIL_* — never in the code).
 * Plain text (password reset) and the branded notification template used by the notification center.
 */
final class Mailer
{
    private static ?SymfonyMailer $mailer = null;
    private static ?string $lastError = null;

    private const TOPIC_LABEL = [
        'program' => 'ፕሮግራም', 'attendance' => 'ክትትል', 'project' => 'ፕሮጀክት', 'department' => 'ክፍል',
        'education' => 'ትምህርት', 'property' => 'ንብረት', 'payment' => 'ክፍያ', 'mezmur' => 'መዝሙር',
        'sinksar' => 'ስንክሳር', 'system' => 'አስተዳደር',
    ];

    public static function configured(): bool
    {
        $c = config('mz.smtp');
        return (bool) (! empty($c['host']) && ! empty($c['from']));
    }

    public static function status(): array
    {
        return ['configured' => self::configured(), 'error' => self::$lastError];
    }

    public static function reset(): void
    {
        self::$mailer = null;
        self::$lastError = null;
    }

    public static function setTransportForTesting(?TransportInterface $transport): void
    {
        self::$mailer = $transport ? new SymfonyMailer($transport) : null;
        self::$lastError = null;
    }

    public static function fromAddress(): Address
    {
        $c = config('mz.smtp');
        $raw = trim((string) ($c['from'] ?? ''));
        $name = trim((string) ($c['from_name'] ?? ''));
        if ($raw === '') {
            throw new \RuntimeException('SMTP_FROM / MAIL_FROM_ADDRESS is not configured');
        }
        if (str_contains($raw, '<')) {
            return Address::create($raw);
        }
        return $name !== '' ? new Address($raw, $name) : new Address($raw);
    }

    private static function mailer(): SymfonyMailer
    {
        if (! self::$mailer) {
            $c = config('mz.smtp');
            $port = (int) ($c['port'] ?: 587);
            $enc = strtolower((string) ($c['encryption'] ?? ''));
            $tls = match ($enc) {
                'ssl', 'smtps', 'implicit' => true,
                'tls', 'starttls', 'none', 'off', 'null' => false,
                default => $port === 465,
            };
            $transport = new EsmtpTransport((string) $c['host'], $port, $tls);
            if (in_array($enc, ['none', 'off', 'null'], true)) {
                $transport->setAutoTls(false);
            }
            $stream = $transport->getStream();
            if ($stream instanceof SocketStream) {
                $stream->setTimeout(15);
            }
            if (! empty($c['user'])) {
                $transport->setUsername((string) $c['user']);
                $transport->setPassword((string) ($c['password'] ?? ''));
            }
            self::$mailer = new SymfonyMailer($transport);
        }
        return self::$mailer;
    }

    public static function send(string $to, string $subject, string $text): bool
    {
        if (! self::configured()) {
            self::$lastError = 'SMTP_NOT_CONFIGURED';
            if (! config('mz.is_prod')) {
                Log::info('[dev] email not sent (SMTP not configured)', ['to' => $to, 'subject' => $subject]);
            }
            return false;
        }
        try {
            self::mailer()->send((new Email())->from(self::fromAddress())->to($to)->subject($subject)->text($text));
            self::$lastError = null;
            return true;
        } catch (\Throwable $e) {
            self::$lastError = $e->getMessage();
            self::$mailer = null;
            Log::error('failed to send email', ['error' => $e->getMessage()]);
            return false;
        }
    }

    /** One notification in the branded template. $n = [name?, title, body, topic?, at?, link?]. */
    public static function sendNotification(string $to, array $n): bool
    {
        if (! self::configured()) {
            self::$lastError = 'SMTP_NOT_CONFIGURED';
            return false;
        }
        try {
            $title = (string) ($n['title'] ?? '');
            $body = (string) ($n['body'] ?? '');
            $link = ! empty($n['link']) ? (string) $n['link'] : null;
            $html = self::render($n);
            $text = "{$title}\n\n{$body}\n\n" . self::when($n['at'] ?? null) . ($link ? "\n\n{$link}" : '') . "\n\n— መሠረተ ሕይወት ሰንበት ትምህርት ቤት";
            $email = (new Email())->from(self::fromAddress())->to($to)->subject('መሠረተ ሕይወት · ' . $title)->text($text)->html($html);
            $logo = resource_path('static/logo.jpg');
            if (is_file($logo)) $email->embedFromPath($logo, 'logo', 'image/jpeg');
            self::mailer()->send($email);
            self::$lastError = null;
            return true;
        } catch (\Throwable $e) {
            self::$lastError = $e->getMessage();
            Log::error('failed to send notification email', ['error' => $e->getMessage()]);
            self::$mailer = null; // a broken connection is rebuilt on the next send
            return false;
        }
    }

    /** "12 መስከረም 2019 ዓ.ም. · 14:30" (local time, Ethiopian date). */
    public static function when(mixed $at): string
    {
        $d = Dates::of($at) ?? Dates::now();
        return \App\Mz\Services\ReportExport::ethiopianDate($d) . ' · ' . $d->setTimezone(Dates::tz())->format('H:i');
    }

    public static function render(array $n): string
    {
        $e = fn ($s) => htmlspecialchars((string) ($s ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $title = (string) ($n['title'] ?? '');
        $body = nl2br($e($n['body'] ?? ''));
        $topicKey = (string) ($n['topic'] ?? 'system');
        $topic = self::TOPIC_LABEL[$topicKey] ?? self::TOPIC_LABEL['system'];
        $link = ! empty($n['link']) ? (string) $n['link'] : null;
        $button = $link ? '<tr><td style="padding:8px 28px 28px"><a href="' . $e($link) . '" style="display:inline-block;background:#6e1423;color:#ffffff;text-decoration:none;font-weight:600;font-size:15px;padding:12px 26px;border-radius:100px">በመተግበሪያው ይክፈቱ</a></td></tr>' : '';
        $greeting = ! empty($n['name']) ? '<p style="margin:0 0 12px;color:#3d2e31;font-size:15px">ሰላም ' . $e($n['name']) . '፣</p>' : '';
        return '<!doctype html><html lang="am"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . $e($title) . '</title></head>'
            . '<body style="margin:0;padding:0;background:#f6f1ea;font-family:\'Noto Sans Ethiopic\',\'Nyala\',system-ui,sans-serif">'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f6f1ea;padding:24px 12px"><tr><td align="center">'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:18px;overflow:hidden">'
            . '<tr><td style="background:#6e1423;padding:20px 28px"><table role="presentation" cellpadding="0" cellspacing="0"><tr>'
            . '<td><img src="cid:logo" width="44" height="44" alt="" style="border-radius:10px;display:block;border:2px solid #c8961e"></td>'
            . '<td style="padding-left:12px;color:#ffffff;font-size:17px;font-weight:700">መሠረተ ሕይወት<br><span style="font-size:12px;font-weight:400;color:#f1d9a3">ሰንበት ትምህርት ቤት</span></td>'
            . '</tr></table></td></tr>'
            . '<tr><td style="padding:24px 28px 4px"><span style="display:inline-block;background:#fbf3e2;color:#8a6412;font-size:12px;font-weight:600;padding:4px 12px;border-radius:100px">' . $e($topic) . '</span>'
            . '<h1 style="margin:14px 0 10px;color:#6e1423;font-size:21px;line-height:1.4">' . $e($title) . '</h1>'
            . $greeting
            . '<p style="margin:0 0 14px;color:#3d2e31;font-size:15px;line-height:1.7">' . $body . '</p>'
            . '<p style="margin:0 0 8px;color:#8a7a7d;font-size:13px">🕒 ' . $e(self::when($n['at'] ?? null)) . '</p></td></tr>'
            . $button
            . '<tr><td style="background:#faf7f2;padding:16px 28px;color:#8a7a7d;font-size:12px;line-height:1.6">ይህ መልዕክት ከመሠረተ ሕይወት ሰንበት ትምህርት ቤት መተግበሪያ በራስ-ሰር የተላከ ነው። የኢሜል ማሳወቂያዎችን በመተግበሪያው ቅንብሮች → ማሳወቂያዎች ማስተካከል ይችላሉ።</td></tr>'
            . '</table></td></tr></table></body></html>';
    }
}
