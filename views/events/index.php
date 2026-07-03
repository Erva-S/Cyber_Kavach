<div class="page-shell">
    <header class="section-head" style="display: flex; justify-content: space-between; align-items: center;">
        <div>
            <div class="eyebrow">Module 3</div>
            <h2>Event Management</h2>
            <p>Manage drafts, publish approvals, and live registrations.</p>
        </div>
        <a href="/events/create" class="button button-primary" style="text-decoration: none;">+ Create Event</a>
    </header>

    <div class="card" style="padding: 0; overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse; text-align: left;">
            <thead>
                <tr style="border-bottom: 1px solid #333; background: #1a1a1a;">
                    <th style="padding: 1.25rem 1rem; color: #aaa; font-weight: 600;">Event Title</th>
                    <th style="padding: 1.25rem 1rem; color: #aaa; font-weight: 600;">Date</th>
                    <th style="padding: 1.25rem 1rem; color: #aaa; font-weight: 600;">Capacity</th>
                    <th style="padding: 1.25rem 1rem; color: #aaa; font-weight: 600;">Status</th>
                    <th style="padding: 1.25rem 1rem; color: #aaa; font-weight: 600;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($events)): ?>
                    <tr>
                        <td colspan="5" style="padding: 3rem 1rem; text-align: center; color: #666;">
                            No events found. Click "+ Create Event" to draft your first one!
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($events as $event): ?>
                        <tr style="border-bottom: 1px solid #333;">
                            <td style="padding: 1rem;">
                                <strong style="color: #fff;"><?= htmlspecialchars($event['title']) ?></strong>
                            </td>
                            <td style="padding: 1rem; color: #ccc;">
                                <?= date('M j, Y g:i A', strtotime($event['event_start'])) ?>
                            </td>
                            <td style="padding: 1rem; color: #ccc;">
                                <?= $event['max_attendees'] ? (int)$event['max_attendees'] : 'Unlimited' ?>
                            </td>
                            <td style="padding: 1rem;">
                                <?php
                                    // A dynamic color badge system for your workflow statuses
                                    $badgeColors = [
                                        'draft' => '#475569',              // Slate Gray
                                        'pending_approval' => '#d97706',   // Warning Orange
                                        'published' => '#059669',          // Success Green
                                        'cancelled' => '#dc2626'           // Danger Red
                                    ];
                                    $color = $badgeColors[$event['status']] ?? '#475569';
                                    
                                    // Turns "pending_approval" into "Pending Approval"
                                    $label = ucwords(str_replace('_', ' ', $event['status']));
                                ?>
                                <span style="background: <?= $color ?>; color: #fff; padding: 0.35rem 0.75rem; border-radius: 999px; font-size: 0.75rem; font-weight: bold; white-space: nowrap;">
                                    <?= htmlspecialchars($label) ?>
                                </span>
                            </td>
                            <td style="padding: 1rem;">
                                <a href="/events/<?= $event['ulid'] ?>" class="button button-secondary" style="font-size: 0.8rem; padding: 0.4rem 0.8rem; text-decoration: none;">Manage</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>