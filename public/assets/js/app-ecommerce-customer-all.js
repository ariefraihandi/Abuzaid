/**
 * App eCommerce customer all
 */

'use strict';

function simplifyNumber(value) {
  if (value === 0) {
      return 'Rp. 0';
  }
  return 'Rp. ' + value.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

var currentUuid;

$(document).on('click', '.btn-open-modal', function () {
  currentUuid = $(this).data('uuid');

  $.ajax({
    url: '/get-customer/' + currentUuid,
    type: 'GET',
    success: function (response) {
      var customerData = response.data;

      $('#usernamePlaceholder').text(customerData.name);
      
      // Set the UUID value in the sales and project forms
      $('#sales input[name="customer_uuid"]').val(currentUuid);
      $('#project input[name="customer_uuid"]').val(currentUuid);

      // Display the jenisinvoice modal
      $('#jenisinvoice').modal('show');
    },
    error: function (error) {
      console.error('Error fetching customer data:', error);
    }
  });
});

function continueToModal(modalId) {
  // Hide current modal
  $('#' + modalId).modal('hide');
}

// Handling radio button clicks
$(document).on('click', '#customRadioTemp2, #customRadioTemp1', function () {
  continueToModal('jenisinvoice');
});

// Handling "Continue" button clicks
$(document).on('click', '#continueToSales', function () {
  continueToModal('sales');
});

$(document).on('click', '#continueToProject', function () {
  continueToModal('project');
});


$(document).on('click', '.btn-open-edit-modal', function () {
  // Get the customer UUID from the button's data attribute
  var uuid = $(this).data('uuid');

  // Make an AJAX request to get customer data
  $.ajax({
      url: '/get-customer/' + uuid,
      type: 'GET',
      success: function (response) {
          // Handle the successful response
          var customerData = response.data;

          // Populate form fields with customer data
          $('#editCustomerName').text(customerData.name);
          $('#nameedit').val(customerData.name);
          $('#phoneedit').val(customerData.phone);
          $('#emailedit').val(customerData.email);
          $('#addressedit').val(customerData.address);
          $('#uuidedit').val(customerData.uuid);
          

          // Display the edit customer modal
          $('#editCustomerModal').modal('show');
      },
      error: function (error) {
          // Handle the error
          console.error('Error fetching customer data:', error);
      }
  });
});

function confirmDelete(deleteUrl, customerName) {
  Swal.fire({
      title: 'Are you sure?',
      text: `You are about to delete?. Aksi Ini Juga Memicu Penghapusan Data Invoice Dan Transaksi Custumer.`,
      icon: 'warning',
      showCancelButton: true,
      confirmButtonColor: '#d33',
      cancelButtonColor: '#3085d6',
      confirmButtonText: 'Yes, delete it!'
  }).then((result) => {
      if (result.isConfirmed) {
          // If the user confirms, proceed with the delete action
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
