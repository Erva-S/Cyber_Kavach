<div class="page-shell" style="max-width: 800px; margin: 0 auto;">
    
    <?php if ($event['poster_path']): ?>
        <div style="width: 100%; height: 350px; border-radius: 12px; overflow: hidden; margin-bottom: 2rem; background: #000; box-shadow: 0 4px 20px rgba(0,0,0,0.5);">
            <img src="<?= htmlspecialchars($event['poster_path']) ?>" alt="Event Poster" style="width: 100%; height: 100%; object-fit: cover; opacity: 0.9;">
        </div>
    <?php endif; ?>

    <header style="text-align: center; margin-bottom: 3rem;">
        <span style="background: rgba(59, 130, 246, 0.1); color: #60a5fa; padding: 0.5rem 1rem; border-radius: 999px; font-size: 0.85rem; font-weight: bold; margin-bottom: 1rem; display: inline-block;">
            Open for Registration
        </span>
        <h1 style="font-size: 2.5rem; margin-bottom: 1rem;"><?= htmlspecialchars($event['title']) ?></h1>
        <p style="color: #94a3b8; font-size: 1.1rem; line-height: 1.6; max-width: 600px; margin: 0 auto;">
            <?= nl2br(htmlspecialchars($event['description'] ?: 'Join us for this upcoming CyberKavach event.')) ?>
        </p>
    </header>

    <div class="card" style="margin-bottom: 2rem;">
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem;">
            <div>
                <div class="eyebrow">When</div>
                <strong style="color: #fff; font-size: 1.1rem; display: block; margin-top: 0.25rem;">
                    <?= date('l, M j', strtotime($event['event_start'])) ?>
                </strong>
                <span style="color: #ccc; font-size: 0.9rem;">
                    <?= date('g:i A', strtotime($event['event_start'])) ?> - <?= date('g:i A', strtotime($event['event_end'])) ?>
                </span>
            </div>
            <div>
                <div class="eyebrow">Where</div>
                <strong style="color: #fff; font-size: 1.1rem; display: block; margin-top: 0.25rem;">
                    <?= htmlspecialchars($event['location'] ?: 'TBA') ?>
                </strong>
            </div>
            <div>
                <div class="eyebrow">Format</div>
                <strong style="color: #fff; font-size: 1.1rem; display: block; margin-top: 0.25rem;">
                    <?= $event['is_team_event'] ? 'Team Event' : 'Individual Event' ?>
                </strong>
                <?php if ($event['is_team_event']): ?>
                    <span style="color: #ccc; font-size: 0.9rem;">(<?= $event['min_team_size'] ?> to <?= $event['max_team_size'] ?> members)</span>
                <?php endif; ?>
            </div>
            <div>
                <div class="eyebrow">Reward</div>
                <strong style="color: #10b981; font-size: 1.1rem; display: block; margin-top: 0.25rem;">
                    +<?= (int)$event['points_reward'] ?> Points
                </strong>
            </div>
        </div>
    </div>

    <div class="card" style="text-align: center; border: 1px solid #333; background: #111;">
        <h3 style="margin-bottom: 1rem;">Secure Your Spot</h3>
        <p style="color: #ccc; margin-bottom: 1.5rem; font-size: 0.9rem;">Registration closes on <?= date('M j, Y', strtotime($event['event_start'] . ' -1 day')) ?>.</p>
        
        <form action="/register/event/<?= $event['ulid'] ?>/submit" method="POST">
            <input type="hidden" name="_csrf" value="<?= \CyberKavach\Middleware\CSRFMiddleware::getToken() ?>">
            <button type="submit" class="button button-primary" style="width: 100%; max-width: 300px; font-size: 1.1rem; padding: 0.75rem;">
                Register Now
            </button>
        </form>
    </div>
</div>