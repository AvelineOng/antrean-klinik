<?php
/**
 * WhatsApp Chat Handover / Takeover Panel Partial
 * Reusable across Receptionist Dashboard, Admin Dashboard, and Admin WhatsApp Settings.
 */
$waList = $waConversations ?? [];
$handoverCount = 0;
foreach ($waList as $c) {
    if (empty($c['is_bot_active']) || ($c['current_state'] ?? '') === 'HUMAN_HANDOVER') {
        $handoverCount++;
    }
}
$currentUri = $_SERVER['REQUEST_URI'] ?? '/receptionist';
?>
<div class="card" style="border-top: 4px solid #25d366; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); margin-bottom: 2rem;">
    <div class="card-header" style="background: #f0fdf4; padding: 1rem 1.5rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem;">
        <h3 style="font-size: 1.05rem; font-weight: 800; color: #166534; display: flex; align-items: center; gap: 0.5rem; margin: 0;">
            <span>💬</span> Pengalihan Percakapan WhatsApp (Human Handover)
            <?php if ($handoverCount > 0): ?>
                <span class="badge badge-walkin" style="font-size: 0.72rem; padding: 0.2rem 0.6rem; font-weight: 800;">
                    🔴 <?= $handoverCount ?> Butuh Respon Staf
                </span>
            <?php else: ?>
                <span class="badge badge-available" style="font-size: 0.72rem; padding: 0.2rem 0.6rem;">
                    🟢 Semua Bot Otomatis
                </span>
            <?php endif; ?>
        </h3>
        <span style="font-size: 0.78rem; color: #166534; font-weight: 600;">
            Pasien yang membutuhkan interaksi langsung staf / admin
        </span>
    </div>
    <div class="card-body" style="padding: 1.25rem;">
        <p style="font-size: 0.85rem; color: #64748b; margin-bottom: 1rem;">
            Daftar percakapan WhatsApp dari pasien yang menekan menu bantuan admin/resepsionis atau melampaui batas interaksi bot:
        </p>

        <div style="display: flex; flex-direction: column; gap: 0.65rem;">
            <?php if (empty($waList)): ?>
                <div style="text-align: center; padding: 2rem; color: #94a3b8; font-size: 0.88rem;">
                    Belum ada percakapan WhatsApp aktif saat ini.
                </div>
            <?php else: ?>
                <?php foreach ($waList as $conv): ?>
                    <?php 
                        $sd = json_decode($conv['state_data'] ?? '{}', true) ?: []; 
                        $reason = $sd['handover_reason'] ?? null;
                        $profileName = $sd['wa_profile_name'] ?? null;
                        $isHandover = empty($conv['is_bot_active']) || ($conv['current_state'] ?? '') === 'HUMAN_HANDOVER';
                    ?>
                    <div style="background: <?= $isHandover ? '#fefce8' : '#f8fafc' ?>; border: 1px solid <?= $isHandover ? '#fef08a' : '#e2e8f0' ?>; border-radius: 10px; padding: 0.85rem 1.15rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem;">
                        <div>
                            <div style="font-weight: 800; color: #0f172a; font-size: 0.95rem; display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                                <span><?= htmlspecialchars($conv['phone_number']) ?></span>
                                <?php if (!empty($profileName)): ?>
                                    <span style="font-size: 0.82rem; font-weight: 600; color: #475569;">(<?= htmlspecialchars($profileName) ?>)</span>
                                <?php endif; ?>

                                <?php if ($isHandover): ?>
                                    <span class="badge badge-walkin" style="font-size: 0.68rem;">Petugas Mengambil Alih</span>
                                    <?php if ($reason === 'interaction_limit'): ?>
                                        <span class="badge" style="background: #fef3c7; color: #92400e; font-size: 0.68rem; font-weight: 700;">Batas >10 Chat</span>
                                    <?php elseif ($reason === 'user_request'): ?>
                                        <span class="badge" style="background: #e0e7ff; color: #3730a3; font-size: 0.68rem; font-weight: 700;">Menu 6 (Staf)</span>
                                    <?php elseif ($reason === 'staff_takeover'): ?>
                                        <span class="badge" style="background: #f1f5f9; color: #334155; font-size: 0.68rem; font-weight: 700;">Manual Staf</span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="badge badge-available" style="font-size: 0.68rem;">Bot Otomatis</span>
                                <?php endif; ?>
                            </div>
                            <div style="font-size: 0.8rem; color: #64748b; margin-top: 0.25rem;">
                                Status: <code style="background: #e2e8f0; padding: 1px 6px; border-radius: 4px;"><?= htmlspecialchars($conv['current_state']) ?></code> • Pesan Terakhir: <em>"<?= htmlspecialchars(mb_substr($conv['last_message'] ?? '-', 0, 60)) ?>"</em>
                            </div>
                        </div>
                        <div style="display: flex; gap: 0.5rem; align-items: center;">
                            <a href="https://wa.me/<?= htmlspecialchars($conv['phone_number']) ?>" target="_blank" class="btn btn-sm btn-wa" style="font-weight: 700;">
                                Buka Chat WhatsApp ↗
                            </a>
                            <form action="<?= \App\Config\App::baseUrl('/receptionist/toggle-bot') ?>" method="POST" style="display: inline; margin: 0;">
                                <input type="hidden" name="conversation_id" value="<?= $conv['id'] ?>">
                                <input type="hidden" name="is_bot_active" value="<?= $conv['is_bot_active'] ? '0' : '1' ?>">
                                <input type="hidden" name="redirect_to" value="<?= htmlspecialchars($currentUri) ?>">
                                <button type="submit" class="btn btn-sm <?= $conv['is_bot_active'] ? 'btn-secondary' : 'btn-primary' ?>" style="font-weight: 700;">
                                    <?= $conv['is_bot_active'] ? 'Ambil Alih' : 'Kembalikan ke Bot' ?>
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
