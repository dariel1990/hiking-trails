<?php

use App\Models\Town;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Houston's Xplore logos, each with the value it replaces. A logo an admin
     * has already uploaded is kept.
     *
     * @var array<string, array{old: ?string, new: string}>
     */
    private const HOUSTON_LOGOS = [
        'logo' => ['old' => 'images/towns/houston/logo.png', 'new' => 'images/towns/houston/xplore-houston-logo.png'],
        'logo_on_dark' => ['old' => null, 'new' => 'images/towns/houston/xplore-houston-logo-white.png'],
    ];

    /**
     * A second logo for dark backgrounds (a white version), used on the
     * branded page's dark header and footer.
     */
    public function up(): void
    {
        Schema::table('towns', function (Blueprint $table) {
            $table->string('logo_on_dark')->nullable()->after('logo');
        });

        $this->swapHoustonLogos('old', 'new');
    }

    public function down(): void
    {
        $this->swapHoustonLogos('new', 'old');

        Schema::table('towns', function (Blueprint $table) {
            $table->dropColumn('logo_on_dark');
        });
    }

    private function swapHoustonLogos(string $from, string $to): void
    {
        $town = Town::query()->firstWhere('slug', 'houston-bc');

        if (! $town) {
            return;
        }

        foreach (self::HOUSTON_LOGOS as $column => $values) {
            if (blank($town->{$column}) || $town->{$column} === $values[$from]) {
                $town->{$column} = $values[$to];
            }
        }

        $town->save();
    }
};
