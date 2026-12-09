<?php

namespace Tests\Unit;

use App\Mz\Services\Targeting;
use App\Mz\Support\V;
use App\Mz\Support\Z;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class UserFilteringAlignmentTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('full_name');
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('account_type')->default('user');
            $table->string('status')->default('active');
            $table->string('member_group')->default('youth_adult');
            $table->string('member_type')->nullable();
            $table->string('membership_status')->default('active');
            $table->integer('spiritual_level')->nullable();
            $table->unsignedInteger('member_no')->nullable();
            $table->string('device_id')->nullable();
            $table->timestamp('telegram_linked_at')->nullable();
            $table->timestamp('last_login_at')->nullable();
            $table->timestamp('deleted_at')->nullable();
            $table->timestamps();
        });

        Schema::create('member_profiles', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->primary();
            $table->string('gender')->nullable();
            $table->string('marital_status')->nullable();
            $table->string('marriage_type')->nullable();
            $table->string('sub_city')->nullable();
            $table->string('neighborhood')->nullable();
            $table->string('abinet_education')->nullable();
            $table->text('priesthood_ranks')->nullable();
            $table->string('theology_education')->nullable();
            $table->string('secular_education')->nullable();
            $table->string('employer_type')->nullable();
            $table->string('profession_category')->nullable();
            $table->unsignedBigInteger('profession_id')->nullable();
            $table->string('profession')->nullable();
            $table->string('profession_other')->nullable();
            $table->text('church_service')->nullable();
            $table->boolean('pledge_confirmed')->default(false);
            $table->date('birth_date')->nullable();
        });

        DB::table('users')->insert([
            ['id' => 1, 'full_name' => 'Abebe Bikila', 'account_type' => 'user', 'status' => 'active', 'member_type' => 'worker'],
            ['id' => 2, 'full_name' => 'Tigist Alemu', 'account_type' => 'user', 'status' => 'active', 'member_type' => 'student'],
        ]);

        DB::table('member_profiles')->insert([
            [
                'user_id' => 1,
                'gender' => 'male',
                'marital_status' => 'married',
                'marriage_type' => 'teklil',
                'sub_city' => 'ቦሌ',
                'neighborhood' => 'ገርጂ',
                'priesthood_ranks' => json_encode(['deacon']),
                'theology_education' => 'degree',
                'secular_education' => 'masters',
                'employer_type' => 'private',
                'profession_category' => 'ቴክኖሎጂ እና ኢንጂነሪንግ (Technology & Engineering)',
                'church_service' => 'በሰበካ ጉባኤ',
                'pledge_confirmed' => 1,
            ],
            [
                'user_id' => 2,
                'gender' => 'female',
                'marital_status' => 'single',
                'marriage_type' => null,
                'sub_city' => 'የካ',
                'neighborhood' => 'መገናኛ',
                'priesthood_ranks' => json_encode(['none']),
                'theology_education' => 'ss_9',
                'secular_education' => 'degree',
                'employer_type' => 'student',
                'profession_category' => null,
                'church_service' => '   ',
                'pledge_confirmed' => 0,
            ],
        ]);
    }

    public function test_schemas_accept_new_google_form_filters(): void
    {
        $issues = [];
        $body = V::userFilter()->run([
            'sub_city' => 'ቦሌ',
            'neighborhood' => 'ገርጂ',
            'marriage_type' => 'teklil',
            'priesthood_rank' => 'deacon',
            'theology_education' => 'degree',
            'secular_education' => 'masters',
            'employer_type' => 'private',
            'employment_status' => 'worker',
            'profession_category' => 'ቴክኖሎጂ እና ኢንጂነሪንግ (Technology & Engineering)',
            'pledge_confirmed' => true,
            'has_church_service' => true,
        ], [], $issues);

        $this->assertSame([], $issues);
        $this->assertSame('ቦሌ', $body['sub_city']);
        $this->assertTrue($body['pledge_confirmed']);

        $queryIssues = [];
        $query = Z::object(V::userFilterQuery())->run([
            'sub_city' => 'የካ',
            'priesthood_rank' => 'none',
            'theology_education' => 'ss_9',
            'secular_education' => 'degree',
            'employer_type' => 'student',
            'pledge_confirmed' => 'false',
            'has_church_service' => 'false',
        ], [], $queryIssues);

        $this->assertSame([], $queryIssues);
        $this->assertSame('የካ', $query['sub_city']);
        $this->assertFalse($query['pledge_confirmed']);
        $this->assertFalse($query['has_church_service']);
    }

    public function test_targeting_query_filters_by_new_google_form_fields(): void
    {
        $this->assertSame([1], Targeting::query(['sub_city' => 'ቦሌ'])->pluck('u.id')->all());
        $this->assertSame([2], Targeting::query(['neighborhood' => 'መገና'])->pluck('u.id')->all());
        $this->assertSame([1], Targeting::query(['marriage_type' => 'teklil'])->pluck('u.id')->all());
        $this->assertSame([1], Targeting::query(['priesthood_rank' => 'deacon'])->pluck('u.id')->all());
        $this->assertSame([2], Targeting::query(['theology_education' => 'ss_9'])->pluck('u.id')->all());
        $this->assertSame([1], Targeting::query(['secular_education' => 'masters'])->pluck('u.id')->all());
        $this->assertSame([2], Targeting::query(['employer_type' => 'student'])->pluck('u.id')->all());
        $this->assertSame([1], Targeting::query(['pledge_confirmed' => true])->pluck('u.id')->all());
        $this->assertSame([2], Targeting::query(['pledge_confirmed' => false])->pluck('u.id')->all());
        $this->assertSame([1], Targeting::query(['has_church_service' => true])->pluck('u.id')->all());
        $this->assertSame([2], Targeting::query(['has_church_service' => false])->pluck('u.id')->all());
    }
}
