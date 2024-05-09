function confirmDelete(deleteUrl, barang) {
    Swal.fire({
        title: 'Are you sure?',
        text: `Yakin Ingin Menghapus Item "${barang}"?`, // Menggunakan parameter barang
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Yes, delete it!'
    }).then((result) => {
        if (result.isConfirmed) {
            // If the user confirms, proceed to the delete URL
            window.location.href = deleteUrl;
        }
    });
    return false; // Prevent the default link behavior
}

  
function handleDateChange(dateId, dateType) {
    var dateElement = document.getElementById(dateId);
  
    dateElement.addEventListener('change', function () {
        // Mendapatkan nilai tanggal yang baru
        var newDate = this.value;
  
        // Mengatur header CSRF token
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });
  
        // Mengirim data ke controller menggunakan AJAX (jQuery)
        $.ajax({
            url: '/update-invoice-dates',
            type: 'POST',
            data: {
                invoice_id: invoiceNumber,
                new_date: newDate,
                date_type: dateType
            },
            success: function (response) {
                // Menampilkan SweetAlert jika perubahan tanggal berhasil
                if (response.success) {
                    showSweetAlert(response);
                }
            },
            error: function (error) {
                console.error(error);
            }
        });
    });
  }
    
  handleDateChange('created_at', 'created_at');
  handleDateChange('due_date', 'due_date');