<section class="mb-4">
    <header class="mb-3">
        <h2 class="h5 text-dark">
            <?php echo e(__('Profile Information')); ?>

        </h2>
        <p class="text-muted small">
            <?php echo e(__("Update your account's profile information and email address.")); ?>

        </p>
    </header>

    
    <form id="send-verification" method="post" action="<?php echo e(route('verification.send')); ?>">
        <?php echo csrf_field(); ?>
    </form>

    
    <form method="post" action="<?php echo e(route('profile.update')); ?>" class="mt-4">
        <?php echo csrf_field(); ?>
        <?php echo method_field('patch'); ?>

        
        <div class="mb-3">
            <label for="name" class="form-label"><?php echo e(__('Name')); ?></label>
            <input
                type="text"
                id="name"
                name="name"
                class="form-control"
                value="<?php echo e(old('name', $user->name)); ?>"
                required
                autofocus
                autocomplete="name"
            />
            <?php if($errors->has('name')): ?>
                <div class="text-danger small mt-1">
                    <?php echo e($errors->first('name')); ?>

                </div>
            <?php endif; ?>
        </div>

        
        <div class="mb-3">
            <label for="email" class="form-label"><?php echo e(__('Email')); ?></label>
            <input
                type="email"
                id="email"
                name="email"
                class="form-control"
                value="<?php echo e(old('email', $user->email)); ?>"
                required
                autocomplete="username"
            />
            <?php if($errors->has('email')): ?>
                <div class="text-danger small mt-1">
                    <?php echo e($errors->first('email')); ?>

                </div>
            <?php endif; ?>

            
            <?php if($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail()): ?>
                <div class="mt-2">
                    <p class="small text-danger">
                        <?php echo e(__('Your email address is unverified.')); ?>

                    </p>
                    <button
                        form="send-verification"
                        class="btn btn-link p-0 small text-primary"
                    >
                        <?php echo e(__('Click here to re-send the verification email.')); ?>

                    </button>
                    <?php if(session('status') === 'verification-link-sent'): ?>
                        <p class="small text-success mt-1">
                            <?php echo e(__('A new verification link has been sent to your email address.')); ?>

                        </p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>

        
        <div class="d-flex align-items-center gap-3">
            <button type="submit" class="btn btn-primary"><?php echo e(__('Save')); ?></button>

            <?php if(session('status') === 'profile-updated'): ?>
                <p
                    class="small text-success mb-0"
                    data-bs-toggle="collapse"
                    data-bs-target="#profileUpdatedAlert"
                    aria-expanded="true"
                    aria-controls="profileUpdatedAlert"
                >
                    <?php echo e(__('Saved.')); ?>

                </p>
            <?php endif; ?>
        </div>
    </form>
</section>
<?php /**PATH D:\projects\Asas\Asas-IMS_v2\resources\views/profile/partials/update-profile-information-form.blade.php ENDPATH**/ ?>