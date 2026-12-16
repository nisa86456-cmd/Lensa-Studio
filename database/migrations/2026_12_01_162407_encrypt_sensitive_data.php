<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table): void {
            $table->string('phone_index')->nullable()->after('phone')->index();
            $table->text('name')->change();
            $table->text('phone')->change();
            $table->text('email')->nullable()->change();
            $table->text('address')->nullable()->change();
        });

        DB::table('clients')->orderBy('id')->each(function (stdClass $client): void {
            DB::table('clients')->where('id', $client->id)->update([
                'name' => encrypt($client->name, false),
                'phone' => encrypt($client->phone, false),
                'email' => $client->email === null ? null : encrypt($client->email, false),
                'address' => $client->address === null ? null : encrypt($client->address, false),
                'notes' => $client->notes === null ? null : encrypt($client->notes, false),
                'phone_index' => self::phoneFingerprint($client->phone),
            ]);
        });

        DB::table('payments')->whereNotNull('notes')->orderBy('id')->each(function (stdClass $payment): void {
            DB::table('payments')->where('id', $payment->id)->update([
                'notes' => encrypt($payment->notes, false),
            ]);
        });

        DB::table('users')->orderBy('id')->each(function (stdClass $user): void {
            DB::table('users')->where('id', $user->id)->update([
                'two_factor_secret' => $user->two_factor_secret === null ? null : encrypt($user->two_factor_secret, false),
                'two_factor_recovery_codes' => $user->two_factor_recovery_codes === null ? null : encrypt($user->two_factor_recovery_codes, false),
            ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('clients')->orderBy('id')->each(function (stdClass $client): void {
            DB::table('clients')->where('id', $client->id)->update([
                'name' => decrypt($client->name, false),
                'phone' => decrypt($client->phone, false),
                'email' => $client->email === null ? null : decrypt($client->email, false),
                'address' => $client->address === null ? null : decrypt($client->address, false),
                'notes' => $client->notes === null ? null : decrypt($client->notes, false),
            ]);
        });

        DB::table('payments')->whereNotNull('notes')->orderBy('id')->each(function (stdClass $payment): void {
            DB::table('payments')->where('id', $payment->id)->update([
                'notes' => decrypt($payment->notes, false),
            ]);
        });

        DB::table('users')->orderBy('id')->each(function (stdClass $user): void {
            DB::table('users')->where('id', $user->id)->update([
                'two_factor_secret' => $user->two_factor_secret === null ? null : decrypt($user->two_factor_secret, false),
                'two_factor_recovery_codes' => $user->two_factor_recovery_codes === null ? null : decrypt($user->two_factor_recovery_codes, false),
            ]);
        });

        Schema::table('clients', function (Blueprint $table): void {
            $table->dropIndex(['phone_index']);
            $table->dropColumn('phone_index');
            $table->string('name')->change();
            $table->string('phone')->change();
            $table->string('email')->nullable()->change();
            $table->string('address')->nullable()->change();
        });
    }

    /**
     * Sidik jari telepon untuk pencocokan tanpa membaca data terenkripsi.
     */
    private static function phoneFingerprint(string $phone): string
    {
        return hash_hmac('sha256', $phone, app('encrypter')->getKey());
    }
};
