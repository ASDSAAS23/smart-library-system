<script src="/smart-library-system/assets/js/app.js"></script>

<?php if (isset($flash) && is_array($flash)): ?>
<script>
  document.addEventListener('DOMContentLoaded', () => {
    showToast(<?php echo json_encode($flash['message']); ?>, <?php echo json_encode($flash['type']); ?>);
  });
</script>
<?php endif; ?>

</body>
</html>
