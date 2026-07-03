<div class="page-shell">
    <header class="section-head" style="display: flex; justify-content: space-between; align-items: flex-start;">
        <div>
            <div style="display: flex; gap: 1rem; align-items: center; margin-bottom: 0.5rem;">
                <a href="/events" style="color: #60a5fa; text-decoration: none; font-weight: 500;">&larr; Back to Events</a>
                <?php
                    // Dynamic Badge Status
                    $badgeColors = ['draft' => '#475569', 'pending_approval' => '#d97706', 'published' => '#059669', 'cancelled' => '#dc2626'];
                    $color = $badgeColors[$event['status']] ?? '#475569';
                    $label = ucwords(str_replace('_', ' ', $event['status']));
                ?>
                <span style="background: <?= $color ?>; color: #fff; padding: 0.25rem 0.75rem; border-radius: 999px; font-size: 0.75rem; font-weight: bold;">
                    <?= htmlspecialchars($label) ?>
                </span>
            </div>
            <h2 style="font-size: 2rem; margin: 0;"><?= htmlspecialchars($event['title']) ?></h2>
            <p style="color: #94a3b8; margin-top: 0.5rem;"><?= htmlspecialchars($event['category_id'] ? 'Category ID: ' . $event['category_id'] : 'Uncategorized') ?></p>
        </div>
        
        <div style="display: flex; gap: 1rem; align-items: center;">
            <button class="button button-secondary">Edit Details</button>
            
            <?php if ($event['status'] === 'pending_approval' || $event['status'] === 'draft'): ?>
                <form action="/events/<?= $event['ulid'] ?>/publish" method="POST" style="margin: 0;">
                    
                    <input type="hidden" name="_csrf" value="<?= \CyberKavach\Middleware\CSRFMiddleware::getToken() ?>">
                    
                    <button type="submit" class="button button-primary" style="background: #059669; border-color: #059669; cursor: pointer;">
                        ✓ Approve & Publish
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </header>

    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 2rem; align-items: start;">
        
        <div style="display: flex; flex-direction: column; gap: 2rem;">
            
            <?php if ($event['poster_path']): ?>
            <div class="card" style="padding: 0; overflow: hidden; max-height: 300px; display: flex; align-items: center; justify-content: center; background: #000;">
                <img src="<?= htmlspecialchars($event['poster_path']) ?>" alt="Event Poster" style="width: 100%; object-fit: cover; opacity: 0.8;">
            </div>
            <?php endif; ?>

            <div class="card">
                <h3>Event Brief</h3>
                <p style="color: #ccc; line-height: 1.6; white-space: pre-wrap;"><?= htmlspecialchars($event['description'] ?: 'No description provided.') ?></p>
                
                <hr style="border-color: #333; margin: 1.5rem 0;">
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
                    <div>
                        <div class="eyebrow">Location</div>
                        <strong style="color: #fff; font-size: 1.1rem;"><?= htmlspecialchars($event['location'] ?: 'TBA') ?></strong>
                    </div>
                    <div>
                        <div class="eyebrow">Reward</div>
                        <strong style="color: #10b981; font-size: 1.1rem;">+<?= (int)$event['points_reward'] ?> Points</strong>
                    </div>
                    <div>
                        <div class="eyebrow">Start Time</div>
                        <span style="color: #ccc;"><?= date('l, M j, Y \a\t g:i A', strtotime($event['event_start'])) ?></span>
                    </div>
                    <div>
                        <div class="eyebrow">End Time</div>
                        <span style="color: #ccc;"><?= date('l, M j, Y \a\t g:i A', strtotime($event['event_end'])) ?></span>
                    </div>
                </div>
            </div>

            <div class="card">
                <h3>Attendance & Team Rules</h3>
                <ul style="color: #ccc; line-height: 1.8; margin-top: 1rem; padding-left: 1.5rem;">
                    <li><strong>Team Settings:</strong> <?= $event['is_team_event'] ? "Team Event (Size: {$event['min_team_size']} - {$event['max_team_size']} members)" : "Individual Event" ?></li>
                    <li><strong>Late Arrival:</strong> <?= $event['allow_late_arrival'] ? '<span style="color: #10b981;">Permitted</span>' : '<span style="color: #ef4444;">Strict Enforcement</span>' ?></li>
                    <li><strong>Early Exit:</strong> <?= $event['allow_early_exit'] ? '<span style="color: #10b981;">Permitted</span>' : '<span style="color: #ef4444;">Strict Enforcement</span>' ?></li>
                </ul>
            </div>
        </div>

        <div style="display: flex; flex-direction: column; gap: 2rem;">
            
            <div class="card" style="border: 1px solid #3b82f6; background: rgba(59, 130, 246, 0.05);">
                <div class="eyebrow" style="color: #60a5fa;">Public Registration</div>
                <?php if ($event['status'] === 'published'): ?>
                    <p style="font-size: 0.85rem; color: #ccc; margin-top: 0.5rem; margin-bottom: 1rem;">Share this link with students so they can register or form teams.</p>
                    <input type="text" readonly value="<?= htmlspecialchars($publicLink) ?>" style="width: 100%; padding: 0.75rem; background: #000; border: 1px solid #333; color: #fff; border-radius: 4px; font-family: monospace; font-size: 0.8rem; margin-bottom: 1rem;">
                    <a href="<?= htmlspecialchars($publicLink) ?>" target="_blank" class="button button-primary" style="width: 100%; text-align: center; text-decoration: none;">View Live Page</a>
                <?php else: ?>
                    <div style="padding: 1rem; background: rgba(255,255,255,0.05); border-radius: 6px; text-align: center; margin-top: 1rem;">
                        <span style="font-size: 1.5rem; display: block; margin-bottom: 0.5rem;">🔒</span>
                        <p style="font-size: 0.85rem; color: #94a3b8; margin: 0;">Link is locked.<br>Event must be <strong>Published</strong> to open registrations.</p>
                    </div>
                <?php endif; ?>
            </div>

            <div class="card">
                <h3>Live Capacity</h3>
                <div style="margin-top: 1.5rem;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem; font-size: 0.9rem;">
                        <span style="color: #ccc;">Registered</span>
                        <strong style="color: #fff;">0 / <?= $event['max_attendees'] ? (int)$event['max_attendees'] : '&infin;' ?></strong>
                    </div>
                    <div style="width: 100%; height: 8px; background: #333; border-radius: 4px; overflow: hidden;">
                        <div style="width: 0%; height: 100%; background: #3b82f6;"></div>
                    </div>
                    <p style="font-size: 0.8rem; color: #666; margin-top: 1rem; text-align: center;">Registration backend coming soon.</p>
                </div>
            </div>

        </div>
    </div>
</div>