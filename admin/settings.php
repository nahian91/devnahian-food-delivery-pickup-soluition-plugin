<?php

if ( ! defined( 'ABSPATH' ) ) exit;
/**
 * afdp_ Restaurant Settings - Premium Day-Wise UI
 */

/* 1. Global status checker */
if ( ! function_exists( 'get_afdp_restaurant_status' ) ) {
    function get_afdp_restaurant_status() {
        $schedule    = get_option('afdp_schedule', []);
        $closed_msg  = get_option('afdp_status_message', 'Sorry, we are currently closed!');
        $now          = current_datetime(); 
        $current_day  = $now->format('D'); 
        $current_time = $now->format('H:i');

        if ( !isset($schedule[$current_day]) || empty($schedule[$current_day]['enabled']) ) {
            return ['is_open' => false, 'message' => $closed_msg];
        }

        $today_data = $schedule[$current_day];
        $current_ts = strtotime($current_time);
        $open_ts    = strtotime($today_data['open']);
        $close_ts   = strtotime($today_data['close']);

        if ($current_ts >= $open_ts && $current_ts <= $close_ts) {
            return ['is_open' => true, 'message' => ''];
        }
        return ['is_open' => false, 'message' => $closed_msg];
    }
}

function afdp_settings_tab() {
    // Save Logic
    if (isset($_POST['afdp_save_settings'])) {
        update_option('afdp_status_message', sanitize_textarea_field($_POST['afdp_status_message']));
        $new_schedule = [];
        $days = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
        foreach ($days as $day) {
            $new_schedule[$day] = [
                'enabled' => isset($_POST['afdp_days'][$day]['enabled']) ? 1 : 0,
                'open'    => sanitize_text_field($_POST['afdp_days'][$day]['open']),
                'close'   => sanitize_text_field($_POST['afdp_days'][$day]['close']),
            ];
        }
        update_option('afdp_schedule', $new_schedule);
        echo '<div class="notice notice-success is-dismissible"><p>Schedule Synced Successfully.</p></div>';
    }

    $message  = get_option('afdp_status_message', 'Sorry, we are currently closed!');
    $schedule = get_option('afdp_schedule', []);
    $status   = get_afdp_restaurant_status();
    $days     = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
    ?>

    <style>
        /* Modern Switch Styling */
        .afdp-switch { position: relative; display: inline-block; width: 44px; height: 22px; }
        .afdp-switch input { opacity: 0; width: 0; height: 0; }
        .afdp-slider { position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0; background-color: #cbd5e1; transition: .4s; border-radius: 34px; }
        .afdp-slider:before { position: absolute; content: ""; height: 16px; width: 16px; left: 3px; bottom: 3px; background-color: white; transition: .4s; border-radius: 50%; }
        input:checked + .afdp-slider { background-color: #10b981; }
        input:checked + .afdp-slider:before { transform: translateX(22px); }
        
        /* Layout Helpers */
        .afdp-day-card { transition: all 0.3s ease; border: 1px solid #e2e8f0; }
        .afdp-day-card.active { background: #fff; border-color: #10b981; box-shadow: 0 4px 12px rgba(16, 185, 129, 0.08); }
        .afdp-day-card.inactive { background: #f8fafc; opacity: 0.6; }
        .afdp-time-input { border: 1px solid #d1d5db; border-radius: 8px; padding: 6px 10px; font-size: 14px; color: #1f2937; outline: none; transition: border-color 0.2s; }
        .afdp-time-input:focus { border-color: #3b82f6; ring: 2px rgba(59, 130, 246, 0.1); }
    </style>

    <div style="padding: 20px; max-width: 1000px; font-family: 'Inter', -apple-system, sans-serif;">
        <div style="background: #fff; border-radius: 20px; box-shadow: 0 10px 25px -5px rgba(0,0,0,0.05); border: 1px solid #e2e8f0; overflow: hidden;">
            
            <div style="padding: 30px; background: linear-gradient(to right, #ffffff, #f8fafc); border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <h2 style="margin: 0; font-size: 22px; font-weight: 800; color: #0f172a;">Store Availability</h2>
                    <p style="margin: 5px 0 0; color: #64748b; font-size: 14px;">Define your weekly operational window and shift times.</p>
                </div>
                <div style="text-align: right;">
                    <div style="display: inline-flex; align-items: center; padding: 8px 16px; border-radius: 99px; font-size: 12px; font-weight: 700; background: <?php echo $status['is_open'] ? '#dcfce7' : '#fee2e2'; ?>; color: <?php echo $status['is_open'] ? '#15803d' : '#b91c1c'; ?>;">
                        <span style="margin-right: 8px;">●</span> <?php echo $status['is_open'] ? 'WE ARE OPEN' : 'WE ARE CLOSED'; ?>
                    </div>
                </div>
            </div>

            <form method="post" action="">
                <div style="display: grid; grid-template-columns: 1.5fr 1fr; gap: 0;">
                    
                    <div style="padding: 30px; border-right: 1px solid #e2e8f0;">
                        <h4 style="margin: 0 0 20px 0; font-size: 14px; font-weight: 700; color: #475569; text-transform: uppercase; letter-spacing: 0.05em;">Weekly Schedule</h4>
                        
                        <?php foreach ($days as $day) : 
                            $d = isset($schedule[$day]) ? $schedule[$day] : ['enabled' => 0, 'open' => '09:00', 'close' => '22:00'];
                            $active = $d['enabled'];
                        ?>
                        <div class="afdp-day-card <?php echo $active ? 'active' : 'inactive'; ?>" style="display: flex; align-items: center; padding: 16px 20px; border-radius: 12px; margin-bottom: 12px;">
                            <div style="display: flex; align-items: center; gap: 15px; width: 140px;">
                                <label class="afdp-switch">
                                    <input type="checkbox" name="afdp_days[<?php echo esc_attr($day); ?>][enabled]" value="1" <?php checked($active, 1); ?> onchange="this.closest('.afdp-day-card').className = this.checked ? 'afdp-day-card active' : 'afdp-day-card inactive'">
                                    <span class="afdp-slider"></span>
                                </label>
                                <span style="font-weight: 700; color: #1e293b; font-size: 15px;"><?php echo esc_html($day); ?></span>
                            </div>

                            <div style="margin-left: auto; display: flex; align-items: center; gap: 12px;">
                                <input type="time" name="afdp_days[<?php echo esc_attr($day); ?>][open]" value="<?php echo esc_attr($d['open']); ?>" class="afdp-time-input">
                                <span style="color: #94a3b8; font-weight: 600; font-size: 12px;">TO</span>
                                <input type="time" name="afdp_days[<?php echo esc_attr($day); ?>][close]" value="<?php echo esc_attr($d['close']); ?>" class="afdp-time-input">
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <div style="padding: 30px; background: #fafafa;">
                        <div style="margin-bottom: 30px;">
                            <h4 style="margin: 0 0 10px 0; font-size: 14px; font-weight: 700; color: #475569; text-transform: uppercase;">Closed Notification</h4>
                            <p style="font-size: 13px; color: #64748b; margin-bottom: 15px; line-height: 1.5;">This message appears on the checkout and menu pages when your store is set to closed.</p>
                            <textarea name="afdp_status_message" rows="6" style="width: 100%; border-radius: 12px; border: 1px solid #d1d5db; padding: 15px; font-size: 14px; line-height: 1.6; resize: none; box-shadow: inset 0 2px 4px rgba(0,0,0,0.02);" placeholder="e.g. Our kitchen is currently resting. We will be back tomorrow at 9 AM!"><?php echo esc_textarea($message); ?></textarea>
                        </div>

                        <div style="background: #eff6ff; border-radius: 12px; padding: 20px; border: 1px solid #dbeafe;">
                            <h5 style="margin: 0 0 8px 0; color: #1e40af; font-size: 13px; font-weight: 700;">Timezone Sync</h5>
                            <p style="margin: 0; font-size: 12px; color: #1e40af; opacity: 0.8; line-height: 1.4;">
                                Your store follows the <strong>WordPress General Settings</strong> timezone. Ensure your "City" is correctly set to prevent order timing issues.
                            </p>
                        </div>
                    </div>
                </div>

                <div style="padding: 20px 30px; background: #fff; border-top: 1px solid #e2e8f0; text-align: right;">
                    <button type="submit" name="afdp_save_settings" style="background: #0f172a; color: #fff; border: none; padding: 12px 32px; border-radius: 10px; font-weight: 700; font-size: 14px; cursor: pointer; transition: all 0.2s; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);">
                        Apply Schedule
                    </button>
                </div>
            </form>
        </div>
    </div>
    <?php
}