<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The OOFscore Champion awards quote the final standings ("892.5 points"
 * and the top five in the evidence). They double with the standings (see
 * double_oofscore_points), so they read whole points as a rebuild of the
 * season would give them.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $this->scale(2);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $this->scale(0.5);
    }

    private function scale(float $factor): void
    {
        $awards = DB::table('achievement_awards')
            ->join('achievements', 'achievements.id', '=', 'achievement_awards.achievement_id')
            ->where('achievements.key', 'oofscore_champion')
            ->get(['achievement_awards.id', 'achievement_awards.detail', 'achievement_awards.evidence']);

        foreach ($awards as $award) {
            $detail = preg_replace_callback('/^(\d+(?:\.\d+)?) points$/', fn (array $match): string => $this->figure((float) $match[1] * $factor).' points', (string) $award->detail);
            $evidence = $award->evidence === null ? null : json_decode($award->evidence, true);

            foreach ($evidence['rows'] ?? [] as $index => $row) {
                if (isset($row['points'])) {
                    $evidence['rows'][$index]['points'] = $this->number((float) $row['points'] * $factor);
                }
            }

            DB::table('achievement_awards')->where('id', $award->id)->update([
                'detail' => $detail,
                'evidence' => $evidence === null ? null : json_encode($evidence, JSON_UNESCAPED_UNICODE),
            ]);
        }
    }

    private function number(float $points): int|float
    {
        return floor($points) === $points ? (int) $points : $points;
    }

    private function figure(float $points): string
    {
        return (string) $this->number($points);
    }
};
