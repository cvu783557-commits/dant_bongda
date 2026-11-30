@extends('layouts.admin')
@section('title', 'Quản lý chính sách')
@section('content')

<div class="mb-4">
    <h1 class="fw-bold mb-1">Quản lý chính sách</h1>
    <p class="text-muted mb-0">Nội dung được hiển thị công khai tại mục Chính sách trên trang chủ.</p>
</div>

<?php if ($success): ?>
    <div class="alert alert-success" role="alert"><?php echo e($success); ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger" role="alert"><?php echo e($error); ?></div>
<?php endif; ?>

<div class="card border-0 shadow-sm">
    <div class="card-body p-4">
        <form method="post" action="<?php echo route('admin/policies'); ?>">
            <input type="hidden" name="_csrf_token" value="<?php echo e($csrfToken); ?>">
            <div class="mb-3">
                <label for="policy-title" class="form-label fw-semibold">Tiêu đề</label>
                <input id="policy-title" type="text" name="title" class="form-control" maxlength="150"
                       value="<?php echo e($policy['title']); ?>" required>
            </div>
            <div class="mb-4">
                <label for="policy-content" class="form-label fw-semibold">Nội dung chính sách</label>
                <textarea id="policy-content" name="content" class="form-control" rows="18" maxlength="30000"
                          aria-describedby="policy-help" required><?php echo e($policy['content']); ?></textarea>
                <div id="policy-help" class="form-text">Văn bản thuần; xuống dòng sẽ được giữ nguyên khi hiển thị. Tối đa 30.000 ký tự.</div>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <button type="submit" class="btn btn-success px-4">Lưu chính sách</button>
                <a class="btn btn-outline-secondary" href="<?php echo route('policies'); ?>" target="_blank" rel="noopener">Xem trang chính sách</a>
            </div>
        </form>
    </div>
</div>

@endsection
