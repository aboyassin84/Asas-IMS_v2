<footer class="bg-dark text-center text-white py-1 border-top no-print">
    <div class="container">
       <div>
        جميع الحقوق محفوظة &copy; <?php echo e(date('Y')); ?>

        <?php echo e(trim((string) config('app.company_name', 'شركة أساس'))); ?>

    </div>
</footer>
<style>
@media print {
    .no-print {
        display: none !important;
    }
}
</style><?php /**PATH E:\Asas\Asas-IMS_v2\resources\views/layouts/footer.blade.php ENDPATH**/ ?>