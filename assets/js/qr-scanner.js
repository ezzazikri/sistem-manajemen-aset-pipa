function generateQR(assetId) {
    $.ajax({
        url: '../api/api.php',
        type: 'POST',
        data: {
            action: 'generate_qr',
            asset_id: assetId
        },
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                alert('QR Code berhasil dibuat: ' + response.qr_file);
                // Refresh atau update tampilan
                location.reload();
            } else {
                alert('Error: ' + response.message);
            }
        },
        error: function(xhr, status, error) {
            console.error('AJAX Error:', error);
            alert('Terjadi kesalahan saat generate QR code');
        }
    });
}
