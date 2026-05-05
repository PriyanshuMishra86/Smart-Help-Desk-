<!-- Toastify CSS & JS -->
<link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/toastify-js/src/toastify.min.css">
<script type="text/javascript" src="https://cdn.jsdelivr.net/npm/toastify-js"></script>

<script>
    function showToast(message, type) {
        let bgColor = type === 'success' ? "linear-gradient(to right, #10b981, #059669)" : "linear-gradient(to right, #ef4444, #dc2626)";
        if (type === 'info') bgColor = "linear-gradient(to right, #3b82f6, #2563eb)";
        if (type === 'warning') bgColor = "linear-gradient(to right, #f59e0b, #d97706)";
        
        Toastify({
            text: message,
            duration: 10000,
            close: true,
            gravity: "top", 
            position: "right",
            stopOnFocus: true, 
            style: {
                background: bgColor,
                borderRadius: "8px",
                fontFamily: "Outfit, sans-serif",
                boxShadow: "0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06)",
                padding: "16px"
            }
        }).showToast();
    }
</script>

<?php
if(isset($_SESSION['toast'])) {
    $toast_msg = addslashes($_SESSION['toast']['msg']);
    $toast_type = addslashes($_SESSION['toast']['type']);
    echo "<script>
        document.addEventListener('DOMContentLoaded', function() {
            showToast('{$toast_msg}', '{$toast_type}');
        });
    </script>";
    unset($_SESSION['toast']); // Clear the toast after displaying
}
?>
