<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class StatusMapper
{
    /**
     * Translates a partner's status into your internal status.
     *
     * @param string $partnerName e.g., 'Amazon'
     * @param string $partnerStatus The status received from the partner's API.
     * @return string|null The corresponding internal status, or null if no mapping is found.
     */
    public function getInternalStatus($partnerName, $partnerStatus)
    {
        $mapping = DB::table('status_mappings')
            ->where('partner_name', $partnerName)
            ->where('partner_status', $partnerStatus)
            ->first();

        return $mapping ? $mapping : null;
    }

    public function getInternalRemarks($partnerName, $partnerStatus)
    {
        $mapping = DB::table('status_mappings')
            ->where('partner_name', $partnerName)
            ->where('partner_status', $partnerStatus)
            ->first();

        return $mapping ? $mapping : null;
    }
}
