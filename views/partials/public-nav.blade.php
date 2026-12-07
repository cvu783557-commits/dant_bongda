<nav class="navbar navbar-expand-lg navbar-dark bg-success">
    <div class="container">
        <a class="navbar-brand fw-bold" href="<?php echo route('/'); ?>">
            <img class="site-brand-logo" src="<?php echo route('site-logo'); ?>" alt="Ball247">
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#topNav" aria-controls="topNav" aria-expanded="false" aria-label="Mở thanh điều hướng">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse justify-content-end" id="topNav">
            <ul class="navbar-nav">
                <li class="nav-item"><a class="nav-link <?php echo ($activeNav ?? '') === 'home' ? 'active' : ''; ?>" href="<?php echo route('/'); ?>">Trang chủ</a></li>
                <li class="nav-item"><a class="nav-link <?php echo ($activeNav ?? '') === 'pitches' ? 'active' : ''; ?>" href="<?php echo route('/'); ?>#pitches">Danh sách sân</a></li>
                <li class="nav-item"><a class="nav-link <?php echo ($activeNav ?? '') === 'pitch11' ? 'active' : ''; ?>" href="<?php echo route('pitches/book-11'); ?>">Đặt sân 11</a></li>
                <li class="nav-item"><a class="nav-link <?php echo ($activeNav ?? '') === 'schedule' ? 'active' : ''; ?>" href="<?php echo route('schedule'); ?>">Xem lịch sân</a></li>
                <li class="nav-item"><a class="nav-link <?php echo ($activeNav ?? '') === 'my-bookings' ? 'active' : ''; ?>" href="<?php echo route('my-bookings'); ?>">Lịch sử đặt sân</a></li>
                <li class="nav-item"><a class="nav-link <?php echo ($activeNav ?? '') === 'services' ? 'active' : ''; ?>" href="<?php echo route('services'); ?>">Dịch vụ</a></li>
                <li class="nav-item"><a class="nav-link <?php echo ($activeNav ?? '') === 'policies' ? 'active' : ''; ?>" href="<?php echo route('policies'); ?>">Chính sách</a></li>
                <?php if (($currentUser['role'] ?? '') === 'USER'): ?>
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($activeNav ?? '') === 'notifications' ? 'active' : ''; ?>" href="<?php echo route('notifications'); ?>">
                            Thông báo<?php if (!empty($notificationCount)): ?> <span class="badge rounded-pill bg-danger"><?php echo (int)$notificationCount; ?></span><?php endif; ?>
                        </a>
                    </li>
                <?php endif; ?>
                <?php if (!empty($currentUser)): ?>
                    <li class="nav-item">
                        <?php if (($currentUser['role'] ?? '') === 'USER'): ?>
                            <a class="nav-link" href="<?php echo route('my-account'); ?>">
                                Xin chào, <?php echo e($currentUser['full_name']); ?> (<?php echo e($currentUser['role']); ?>)
                            </a>
                        <?php else: ?>
                            <span class="nav-link">Xin chào, <?php echo e($currentUser['full_name']); ?> (<?php echo e($currentUser['role']); ?>)</span>
                        <?php endif; ?>
                    </li>
                    <?php if (($currentUser['role'] ?? '') === 'ADMIN'): ?>
                        <li class="nav-item"><a class="nav-link" href="<?php echo route('admin/bookings'); ?>">Quản trị</a></li>
                    <?php endif; ?>
                    <li class="nav-item">
                        <form method="post" action="<?php echo route('logout'); ?>">
                            <input type="hidden" name="_csrf_token" value="<?php echo e(csrfToken()); ?>">
                            <button class="nav-link border-0 bg-transparent" type="submit">Đăng xuất</button>
                        </form>
                    </li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link" href="<?php echo route('login'); ?>">Đăng nhập</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?php echo route('register'); ?>">Đăng ký</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
