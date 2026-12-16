<?php

use App\Models\Town;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * The District of Houston's own branding (houston.ca), each with the
     * placeholder it replaces. Anything an admin has already changed is kept.
     *
     * @var array<string, array{placeholder: ?string, value: string}>
     */
    private const BRANDING = [
        'color' => ['placeholder' => '#C2410C', 'value' => '#485D53'],
        'color_secondary' => ['placeholder' => '#1F3A2E', 'value' => '#282829'],
        'color_accent' => ['placeholder' => '#F2B33D', 'value' => '#ACE3EF'],
        'logo' => ['placeholder' => 'images/towns/placeholders/houston-logo.svg', 'value' => 'images/towns/houston/logo.png'],
        'welcome_line' => [
            'placeholder' => 'Steelhead rivers, waterfall back roads and forest trails, right off Highway 16.',
            'value' => 'Naturally Amazing. A hidden northern gem in the heart of Northwestern BC, with world-class steelhead rivers, vast forests and majestic mountains right at the edge of town.',
        ],
        'contact_phone' => ['placeholder' => '250-555-0142', 'value' => '250-845-2238'],
        'contact_email' => ['placeholder' => null, 'value' => 'doh@houston.ca'],
        'contact_address' => ['placeholder' => 'Houston, BC V0J 1Z0', 'value' => '3367 12th Street, PO Box 370, Houston, BC V0J 1Z0'],
    ];

    public function up(): void
    {
        $this->swap('placeholder', 'value');
    }

    public function down(): void
    {
        $this->swap('value', 'placeholder');
    }

    private function swap(string $from, string $to): void
    {
        $town = Town::query()->firstWhere('slug', 'houston-bc');

        if (! $town) {
            return;
        }

        foreach (self::BRANDING as $column => $values) {
            if (blank($town->{$column}) || $town->{$column} === $values[$from]) {
                $town->{$column} = $values[$to];
            }
        }

        $town->save();
    }
};
