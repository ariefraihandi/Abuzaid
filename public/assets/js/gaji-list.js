'use strict';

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

function confirmDelete(deleteUrl) {
  Swal.fire({
      title: 'Are you sure?',
      text: 'You won\'t be able to revert this!',
      icon: 'warning',
      showCancelButton: true,
      confirmButtonColor: '#d33',
      cancelButtonColor: '#3085d6',
      confirmButtonText: 'Yes, delete it!'
  }).then((result) => {
      if (result.isConfirmed) {
          // If user confirms, proceed with the delete action
          window.location.href = deleteUrl;
      }
  });
  return false; // Prevent the default link behavior
}

function showSweetAlert(response) {
  Swal.fire({
      icon: response.success ? 'success' : 'error',
      title: response.title,   
      text: response.message,
  });
}