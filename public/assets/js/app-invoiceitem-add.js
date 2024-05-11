'use strict';

function simplifyNumber(value) {
  if (value === 0) {
    return '0';
  }
  return new Intl.NumberFormat('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 0 }).format(value);
}


$(document).ready(function () {
  // Handle change in the select element
  $('#select2Product').on('change', function () {
      // Get the selected product ID
      var selectedProductId = $(this).val();

      // Perform AJAX request to get product data based on ID
      $.ajax({
          url: '/get-product/' + selectedProductId,
          type: 'GET',
          success: function (data) {
              // Fill the form with product data
              $('#kode_barang').val(data.kode || '');
              $('#barang').val(data.name || '');
              $('#deskripsi').val(data.deskripsi || '');

              // Recalculate total
              calculateTotal();
          },
          error: function () {
              alert('Failed to fetch product data.');
          }
      });
  });

  $.ajax({
      url: '/get-products', // Replace with the correct URL to fetch products
      type: 'GET',
      success: function (products) {
          // Iterate through the products and append options to the select element
          $('#select2Product').append('<option value="">Select</option>');
          products.forEach(function (product) {
              $('#select2Product').append('<option value="' + product.id + '">' + product.name + '</option>');
          });

          // Initialize Select2
          $('#select2Product').select2();
      },
      error: function () {
          alert('Failed to fetch product data.');
      }
  });
});

function bulatkanUkuran(ukuran) {
  // Jika ukuran kurang dari atau sama dengan 0 cm, bulatkan ke 1 cm
  if (ukuran <= 0) {
    return 100;
  } else {
    return ukuran;
  }
}

function calculateTotal() {
  var hargaSatuan = parseFloat($('#harga_satuan').val().replace(/[^\d]/g, '')) || 0;
  var qty = parseInt($('#qty').val()) || 0;
  var discount = parseFloat($('#discount').val().replace(/[^\d]/g, '')) || 0;
  var tax = parseFloat($('#tax').val()) || 0;

  // Ambil nilai ukuran a dan b dari input
  var ukurana = parseFloat($('#ukurana').val()) || 0;
  var ukuranb = parseFloat($('#ukuranb').val()) || 0;

  // Bulatkan ukuran a dan b
  var bulatUkurana = bulatkanUkuran(ukurana) / 100;
  var bulatUkuranb = bulatkanUkuran(ukuranb) / 100;

  // Perhitungan total berdasarkan ukuran yang sudah dibulatkan
  var volume = bulatUkurana * bulatUkuranb;
  var total = (hargaSatuan * qty * volume) - discount + ((hargaSatuan * qty * volume - discount) * (tax / 100));

  // Format dan tampilkan total
  var formattedTotal = 'Rp. ' + total.toLocaleString('id-ID', {
      minimumFractionDigits: 2,
      maximumFractionDigits: 2
  });

  $('#total').text(formattedTotal);
}

function updateSisa(id, totalAmount, panjarAmount, sisaId) {
  const formattedValue = $('#' + id).val().replace(/[^\d]/g, '');
  const amount = parseFloat(formattedValue) || 0;

  const sisa = totalAmount - panjarAmount - amount;

  // Format the Sisa value with currency symbol
  const formattedSisa = new Intl.NumberFormat('id-ID', {
      style: 'currency',
      currency: 'IDR',
      minimumFractionDigits: 0,
      maximumFractionDigits: 0,
  }).format(sisa);

  // Set the formatted Sisa value to the specified input field
  $('#' + sisaId).val(formattedSisa.replace('Rp', ''));
}

function formatCurrency(input, id) {
  const value = input.value.replace(/[^\d]/g, '');

  // Format the number with currency symbol
  const formattedValue = new Intl.NumberFormat('id-ID', {
      style: 'currency',
      currency: 'IDR',
      minimumFractionDigits: 0,
      maximumFractionDigits: 0,
  }).format(value);

  // Set the formatted value to the specified input field
  $('#' + id).val(formattedValue.replace('Rp', ''));
}

function openModal(invoiceNumber) {
  var modalId = '#metodebayar' + invoiceNumber;
  $(modalId).modal('show');
}

function number_format(number) {
  return number.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ",");
}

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

// Menampilkan SweetAlert berdasarkan respons
function showSweetAlert(response) {
  Swal.fire({
      icon: response.success ? 'success' : 'error',
      title: response.title,
      text: response.message,
  });
}
