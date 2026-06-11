<?php
$pageTitle = 'Home';
require_once __DIR__ . '/includes/header.php';
?>

<div class="hero" style="background: linear-gradient(135deg, var(--primary), #312e81); color: white; padding: 6rem 1.5rem; text-align: center; border-radius: 0 0 2rem 2rem; margin-top: -2rem; box-shadow: var(--shadow-lg);">
    <div class="container">
        <h1 style="color: white; font-size: 3.5rem; margin-bottom: 1.5rem; letter-spacing: -0.05em;">Intelligent Queue Management</h1>
        <p style="font-size: 1.25rem; color: #c7d2fe; max-width: 600px; margin: 0 auto 2.5rem; line-height: 1.6;">
            Ditch the physical waiting line. Book your queue token online, track your position in real-time, and get notified when it's your turn.
        </p>
        
        <div style="display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap;">
            <?php if (isLoggedIn()): ?>
                <a href="<?= currentUser()['role'] === 'admin' ? '/admin/index.php' : (currentUser()['role'] === 'staff' ? '/staff/counter.php' : '/customer/dashboard.php') ?>" class="btn" style="background: white; color: var(--primary); font-size: 1.125rem; padding: 0.875rem 2rem;">
                    Go to Dashboard <i class="fas fa-arrow-right"></i>
                </a>
            <?php else: ?>
                <a href="/register.php" class="btn" style="background: white; color: var(--primary); font-size: 1.125rem; padding: 0.875rem 2rem;">
                    Get Started <i class="fas fa-arrow-right"></i>
                </a>
                <a href="/kiosk/" class="btn" style="background: rgba(255,255,255,0.2); color: white; border: 1px solid rgba(255,255,255,0.3); font-size: 1.125rem; padding: 0.875rem 2rem; backdrop-filter: blur(10px);">
                    Self-Service Kiosk <i class="fas fa-tablet-alt"></i>
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="container" style="margin-top: -3rem; position: relative; z-index: 10;">
    <div class="grid grid-3">
        <div class="card" style="text-align: center; padding: 2.5rem 1.5rem; border-top: 4px solid var(--primary);">
            <div style="width: 64px; height: 64px; background: #e0e7ff; color: var(--primary); border-radius: 16px; display: flex; align-items: center; justify-content: center; font-size: 2rem; margin: 0 auto 1.5rem;">
                <i class="fas fa-mobile-alt"></i>
            </div>
            <h3>Book Anywhere</h3>
            <p style="color: var(--text-muted); margin-top: 0.75rem;">Generate your token from your smartphone before you even arrive at the location.</p>
        </div>
        
        <div class="card" style="text-align: center; padding: 2.5rem 1.5rem; border-top: 4px solid var(--secondary);">
            <div style="width: 64px; height: 64px; background: #ccfbf1; color: var(--secondary); border-radius: 16px; display: flex; align-items: center; justify-content: center; font-size: 2rem; margin: 0 auto 1.5rem;">
                <i class="fas fa-clock"></i>
            </div>
            <h3>Real-Time Tracking</h3>
            <p style="color: var(--text-muted); margin-top: 0.75rem;">Check your live position in the queue and get an accurate estimated waiting time.</p>
        </div>
        
        <div class="card" style="text-align: center; padding: 2.5rem 1.5rem; border-top: 4px solid var(--warning);">
            <div style="width: 64px; height: 64px; background: #fef3c7; color: var(--warning); border-radius: 16px; display: flex; align-items: center; justify-content: center; font-size: 2rem; margin: 0 auto 1.5rem;">
                <i class="fas fa-bell"></i>
            </div>
            <h3>Turn Reminders</h3>
            <p style="color: var(--text-muted); margin-top: 0.75rem;">Get notified automatically when your turn is approaching so you never miss it.</p>
        </div>
    </div>
</div>

<div class="container" style="margin-top: 5rem; margin-bottom: 2rem;">
    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 2rem;">
        <div>
            <h2>Currently Serving</h2>
            <p style="color: var(--text-muted);">Live updates from our service counters</p>
        </div>
        <a href="/display/screen.php" target="_blank" class="btn btn-outline">
            <i class="fas fa-tv"></i> Open Display Screen
        </a>
    </div>
    
    <?php
    require_once __DIR__ . '/includes/functions.php';
    $serving = getCurrentServing();
    ?>
    
    <?php if (empty($serving)): ?>
        <div class="card" style="padding: 4rem 2rem; text-align: center; background: #f8fafc; border: 2px dashed var(--border);">
            <i class="fas fa-coffee" style="font-size: 3rem; color: #cbd5e1; margin-bottom: 1rem;"></i>
            <h3>No Active Counters</h3>
            <p style="color: var(--text-muted);">All counters are currently closed or have no active tokens.</p>
        </div>
    <?php else: ?>
        <div class="grid grid-4" id="live-serving-grid">
            <?php foreach ($serving as $token): ?>
                <div class="card" style="text-align: center; padding: 2rem; animation: slideDown 0.5s ease-out;">
                    <div style="font-size: 0.875rem; color: var(--text-muted); text-transform: uppercase; font-weight: 600; letter-spacing: 1px; margin-bottom: 0.5rem;">
                        <?= sanitize($token['service_name']) ?>
                    </div>
                    <div style="font-size: 3.5rem; font-family: monospace; font-weight: 800; color: var(--primary); line-height: 1; margin: 1rem 0;">
                        <?= $token['token_number'] ?>
                    </div>
                    <div style="display: inline-block; background: var(--bg-color); border: 1px solid var(--border); padding: 0.5rem 1rem; border-radius: 99px; font-weight: 600; color: var(--text-main);">
                        Counter <?= $token['counter_number'] ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        
        <script>
            // Simple polling for live home page updates
            setInterval(async () => {
                try {
                    const res = await fetch('/api/queue_status.php?action=serving');
                    const data = await res.json();
                    if (data.success && data.serving) {
                        const grid = document.getElementById('live-serving-grid');
                        if (!grid) return;
                        
                        let html = '';
                        data.serving.forEach(token => {
                            html += `
                                <div class="card" style="text-align: center; padding: 2rem; animation: slideDown 0.5s ease-out;">
                                    <div style="font-size: 0.875rem; color: var(--text-muted); text-transform: uppercase; font-weight: 600; letter-spacing: 1px; margin-bottom: 0.5rem;">
                                        ${token.service_name}
                                    </div>
                                    <div style="font-size: 3.5rem; font-family: monospace; font-weight: 800; color: var(--primary); line-height: 1; margin: 1rem 0;">
                                        ${token.token_number}
                                    </div>
                                    <div style="display: inline-block; background: var(--bg-color); border: 1px solid var(--border); padding: 0.5rem 1rem; border-radius: 99px; font-weight: 600; color: var(--text-main);">
                                        Counter ${token.counter_number}
                                    </div>
                                </div>
                            `;
                        });
                        grid.innerHTML = html;
                    }
                } catch (e) {}
            }, 5000);
        </script>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
