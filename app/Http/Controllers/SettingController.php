<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Setting;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function index()
    {
        $settings = [
            'hospital_name_km'               => Setting::get('hospital_name_km', 'មន្ទីរពេទ្យបង្អែក ខេត្តឧត្តរមានជ័យ'),
            'hospital_name_en'               => Setting::get('hospital_name_en', 'Oddar Meanchey Provincial Referral Hospital'),
            'system_title_km'                => Setting::get('system_title_km', 'ប្រព័ន្ធគ្រប់គ្រងឃ្លាំងឱសថស្ថាន'),
            'system_title_en'                => Setting::get('system_title_en', 'Hospital Pharmacy Warehouse Management System'),
            'system_abbr'                    => Setting::get('system_abbr', 'OMCMIS'),
            'hospital_address'               => Setting::get('hospital_address', 'ភូមិសំរោង សង្កាត់សំរោង ក្រុងសំរោង ខេត្តឧត្តរមានជ័យ'),
            'hospital_phone'                 => Setting::get('hospital_phone', '065 941 114'),
            'hospital_email'                 => Setting::get('hospital_email', 'info@omcmis.gov.kh'),
            'low_stock_threshold'            => Setting::get('low_stock_threshold', '20'),
            'near_expiry_days'               => Setting::get('near_expiry_days', '90'),
            'slow_moving_days'               => Setting::get('slow_moving_days', '90'),
            'enable_fefo_enforcement'        => Setting::get('enable_fefo_enforcement', '1'),
            'enable_expiry_alerts'           => Setting::get('enable_expiry_alerts', '1'),
            'require_receiving_verification' => Setting::get('require_receiving_verification', '0'),
            'require_issuing_approval'       => Setting::get('require_issuing_approval', '0'),
            'require_adjustment_approval'    => Setting::get('require_adjustment_approval', '0'),
            'transfer_required_approvals'    => Setting::get('transfer_required_approvals', '1'),
            'request_schedule_mode'          => Setting::get('request_schedule_mode', 'quarterly'),
            'currency'                       => Setting::get('currency', 'KHR / USD'),
        ];

        return view('settings.index', compact('settings'));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'hospital_name_km'            => ['required', 'string', 'max:255'],
            'hospital_name_en'            => ['required', 'string', 'max:255'],
            'system_title_km'             => ['required', 'string', 'max:255'],
            'system_title_en'             => ['required', 'string', 'max:255'],
            'system_abbr'                 => ['required', 'string', 'max:50'],
            'hospital_address'            => ['nullable', 'string', 'max:500'],
            'hospital_phone'              => ['nullable', 'string', 'max:100'],
            'hospital_email'              => ['nullable', 'email', 'max:100'],
            'low_stock_threshold'         => ['required', 'integer', 'min:1'],
            'near_expiry_days'            => ['required', 'integer', 'min:1'],
            'slow_moving_days'            => ['nullable', 'integer', 'min:1', 'max:365'],
            'transfer_required_approvals' => ['nullable', 'integer', 'min:1', 'max:5'],
            'request_schedule_mode'       => ['nullable', 'in:quarterly,monthly,flexible'],
            'currency'                    => ['nullable', 'string', 'max:50'],
        ]);

        $validated['slow_moving_days'] = (string) ($validated['slow_moving_days'] ?? 90);
        $validated['transfer_required_approvals'] = (string) ($validated['transfer_required_approvals'] ?? 1);
        $validated['request_schedule_mode'] = $validated['request_schedule_mode'] ?? 'quarterly';
        $validated['enable_fefo_enforcement'] = $request->has('enable_fefo_enforcement') ? '1' : '0';
        $validated['enable_expiry_alerts'] = $request->has('enable_expiry_alerts') ? '1' : '0';
        $validated['require_receiving_verification'] = $request->has('require_receiving_verification') ? '1' : '0';
        $validated['require_issuing_approval'] = $request->has('require_issuing_approval') ? '1' : '0';
        $validated['require_adjustment_approval'] = $request->has('require_adjustment_approval') ? '1' : '0';

        foreach ($validated as $key => $value) {
            Setting::set($key, $value);
        }

        AuditLog::log('UPDATE_SETTINGS', 'Settings', null, null, $validated);

        return redirect()->route('settings.index')
            ->with('success', 'ការកំណត់ប្រព័ន្ធឃ្លាំងឱសថស្ថាន OMCMIS ត្រូវបានធ្វើបច្ចុប្បន្នភាពដោយជោគជ័យ!');
    }
}
