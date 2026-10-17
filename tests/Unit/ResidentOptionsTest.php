<?php

namespace Tests\Unit;

use App\Support\Csv;
use App\Support\Like;
use App\Support\ResidentOptions;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

/** Helper murni (tanpa database): masking, rentang umur, CSV aman, pola LIKE. */
class ResidentOptionsTest extends TestCase
{
    public function test_mask_hides_the_middle_of_long_identifiers(): void
    {
        $this->assertSame('9912********3456', ResidentOptions::mask('9912000000003456'));
        $this->assertSame(16, strlen(ResidentOptions::mask('9912000000003456')));
        $this->assertSame('', ResidentOptions::mask(null));
        $this->assertSame('1234', ResidentOptions::mask('1234'));
        $this->assertSame('12345678', ResidentOptions::mask('12345678'));
        $this->assertSame('1234*6789', ResidentOptions::mask('123456789'));
    }

    public function test_birth_date_range_for_each_age_group(): void
    {
        $today = Carbon::parse('2026-10-10');

        $this->assertSame(['2020-10-11', '2026-10-10'], ResidentOptions::birthDateRange('balita', $today));
        $this->assertSame(['2013-10-11', '2020-10-10'], ResidentOptions::birthDateRange('anak', $today));
        $this->assertSame(['2008-10-11', '2013-10-10'], ResidentOptions::birthDateRange('remaja', $today));
        $this->assertSame(['1966-10-11', '2008-10-10'], ResidentOptions::birthDateRange('dewasa', $today));
        $this->assertSame([null, '1966-10-10'], ResidentOptions::birthDateRange('lansia', $today));
        $this->assertNull(ResidentOptions::birthDateRange('tidak-ada', $today));
    }

    public function test_csv_cells_starting_with_formula_characters_are_neutralized(): void
    {
        foreach (['=1+1', '+1', '-1', '@SUM(A1)', "\t=x"] as $evil) {
            $this->assertSame("'".$evil, Csv::cell($evil));
        }
        $this->assertSame('Budi', Csv::cell('Budi'));
        $this->assertSame('', Csv::cell(null));
        $this->assertSame('42', Csv::cell(42));
        $this->assertSame(["'=a", 'b'], Csv::row(['=a', 'b']));
    }

    public function test_like_pattern_escapes_wildcards_and_lowercases(): void
    {
        $this->assertSame('%budi%', Like::contains('  BUDI '));
        $this->assertSame('%50!%%', Like::contains('50%'));
        $this->assertSame('%a!_b%', Like::contains('a_b'));
        $this->assertSame('%wow!!%', Like::contains('wow!'));
        $this->assertSame("ESCAPE '!'", Like::ESCAPE);
    }

    public function test_option_lists_are_consistent(): void
    {
        $this->assertSame(['L', 'P'], array_keys(ResidentOptions::GENDERS));
        $this->assertContains('Kepala Keluarga', ResidentOptions::RELATIONS);
        $this->assertSame(['balita', 'anak', 'remaja', 'dewasa', 'lansia'], array_keys(ResidentOptions::AGE_GROUPS));
        foreach (array_keys(ResidentOptions::REQUIRED_FIELDS) as $field) {
            $this->assertIsString($field);
        }
    }
}
