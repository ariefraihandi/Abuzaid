'use strict';



function confirmDelete(deleteUrl, barang) {
    Swal.fire({
        title: 'Are you sure?',
        text: `Yakin Ingin Menghapus "${barang}"?`, // Menggunakan parameter barang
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


// Menambahkan event listener untuk input amount
$('#amount').on('input', function() {
    formatCurrency(this); // Memformat nilai amount setiap kali input berubah
});

function showKaryawanSelect() {
  var statusSelect = document.getElementById("status");
  var karyawanSelectDiv = document.getElementById("karyawanSelectDiv");

  if (statusSelect.value === "5" || statusSelect.value === "8") {
      karyawanSelectDiv.style.display = "block";
  } else {
      karyawanSelectDiv.style.display = "none";
  }
}

function formatCurrency(input) {
    var numericValue = $(input).val().replace(/[^\d]/g, '');
    var trimmedValue = numericValue.replace(/(\d)(?=(\d{3})+(?!\d))/g, '$1,').replace(/^0+/, '');

    if (trimmedValue === '') {
        $(input).val('');
        return;
    }
    $(input).val(trimmedValue);
}

function showSweetAlert(response) {
    Swal.fire({
        icon: response.success ? 'success' : 'error',
        title: response.title,   
        text: response.message,
    });
}