<?php

namespace App\Support;

use App\Models\Exam;
use App\Models\School;
use Illuminate\Http\Request;
use Jenssegers\Agent\Agent;

class MobileExamAccess
{
    public static function isMobileOrTablet(?Request $request = null): bool
    {
        $request ??= request();
        $ua = (string) $request->userAgent();

        $agent = new Agent();
        $agent->setUserAgent($ua);

        if ($agent->isMobile() || $agent->isTablet()) {
            return true;
        }

        // Align with student live.blade.php heuristics for coarse UA gaps.
        if (preg_match('/Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i', $ua)) {
            return true;
        }

        return false;
    }

    public static function schoolAllows(?School $school): bool
    {
        return (bool) ($school?->allow_mobile_exam);
    }

    public static function examAllows(?Exam $exam): bool
    {
        if ($exam === null) {
            return false;
        }

        $rules = $exam->rules ?? [];
        if (is_string($rules)) {
            $rules = json_decode($rules, true) ?? [];
        }

        return (bool) ($rules['allow_mobile_exam'] ?? false);
    }

    /**
     * Phone/tablet may sit the exam when Super Admin unlocked the school
     * or the exam itself is opted in. Either flag is enough so Watch can
     * monitor mobile and tablet as well as laptop.
     */
    public static function isAllowed(?School $school, ?Exam $exam): bool
    {
        return self::schoolAllows($school) || self::examAllows($exam);
    }

    public static function blockMessage(): string
    {
        return 'This exam requires a desktop computer. Mobile and tablet access is not allowed.';
    }
}
