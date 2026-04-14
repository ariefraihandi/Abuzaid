'use strict';

$(function () {
  var dt_customer_table = $('#dataTable');

  if (dt_customer_table.length) {
    var dt_customer = dt_customer_table.DataTable({
      ajax: {
        url: '/get-all-user',
        dataSrc: 'data'
      },
      columns: [
        {
          // Kolom 0: No
          data: null,
          searchable: false, // Jangan ikutkan kolom ini saat pencarian
          orderable: false,  // Jangan izinkan kolom ini di-klik untuk diurutkan
          render: function (data, type, full, meta) {
            return '<div class="text-center">' + (meta.row + 1) + '</div>';
          }
        },
        {
          // Kolom 1: Karyawan (Avatar, Nama, Email, WA, Alamat)
          data: 'Karyawan',
          targets: 1,
          responsivePriority: 1,
          render: function (data, type, full, meta) {
              // PERBAIKAN: Gunakan || (OR) untuk memberikan nilai default jika data NULL dari database
              var $name = full['fullname'] || 'Unknown User',
                  $email = full['email'] || 'No Email',
                  $wa = full['whatsapp'] || '-',
                  $address = full['address'] || '-',
                  $image = full['image'];

              var $output;
              if ($image) {
                  $output = '<img src="' + assetsPath + 'img/staff/' + $image + '" alt="Avatar" class="rounded-circle">';
              } else {
                  // Sekarang aman, karena jika nama null, dia akan ambil huruf 'U' dari 'Unknown User'
                  $output = '<span class="avatar-initial rounded-circle bg-primary">' + $name.charAt(0).toUpperCase() + '</span>';
              }

              // Gabungkan Info Karyawan menggunakan Boxicons
              var $row_output =
                  '<div class="d-flex justify-content-start align-items-start customer-name">' +
                      '<div class="avatar-wrapper mt-1">' +
                          '<div class="avatar me-3">' + $output + '</div>' +
                      '</div>' +
                      '<div class="d-flex flex-column">' +
                          '<span class="fw-medium text-heading mb-1">' + $name + '</span>' +
                          '<small class="text-muted text-nowrap"><i class="bx bx-envelope bx-xs me-1"></i>' + $email + '</small>' +
                          '<small class="text-muted text-nowrap mt-1"><i class="bx bxl-whatsapp bx-xs me-1"></i>' + $wa + '</small>' +
                          '<small class="text-muted mt-1" style="max-width: 250px; white-space: normal;"><i class="bx bx-map bx-xs me-1"></i>' + $address + '</small>' +
                      '</div>' +
                  '</div>';
              return $row_output;
          }
        },
        { 
          // Kolom 2: Username
          data: 'username',
          className: 'text-center'
        },
        { 
          // Kolom 3: Gaji & Rekening
          data: 'salary',
          render: function (data, type, full, meta) {
              var $salary = full['salary'];
              var $rekening = full['rekening'];
              
              return '<div class="d-flex flex-column">' +
                       '<span class="fw-medium text-success mb-1">' + $salary + '</span>' +
                       '<small class="text-muted text-nowrap"><i class="bx bx-credit-card bx-xs me-1"></i>' + $rekening + '</small>' +
                     '</div>';
          }
        }, 
        { 
          // Kolom 4: Status
          data: 'status',
          className: 'text-center'
        },
        { 
          // Kolom 5: Since
          data: 'created_at',
          className: 'text-center'
        },
        {
          // Kolom 6: Actions
          data: null,
          className: 'text-center',
          render: function (data, type, full, meta) {
            var id = full.id;
            return (
              '<div class="d-flex justify-content-center align-items-center">' +
              '<a href="#" class="text-body" data-bs-toggle="modal" data-bs-target="#editUserModal' + id + '">' +
              '<i class="bx bxs-message-square-edit mx-1"></i>' +
              '</a>' +
              '<a href="#" class="text-body" onclick="return confirmDelete(\'/delete/user?id=' + id + '\')">' +
              '<i class="bx bx-trash mx-1 text-danger"></i>' +
              '</a>' +
              '<a href="/send-message?id=' + id + '&type=user" class="text-body" target="_blank">' +
              '<i class="bx bxl-whatsapp mx-1 text-success"></i>' + 
              '</a>' +
              '</div>'
            );
          }
        }       
      ],
      // PENTING: Kosongkan array order agar DataTables tidak melakukan sorting awal.
      // Dengan begini, tabel akan 100% mengikuti urutan dari Controller Laravel.
      order: [],       
      dom: 
      '<"row mx-1"' +
      '<"col-12 col-md-6 d-flex align-items-center justify-content-center justify-content-md-start gap-3"l<"dt-action-buttons text-xl-end text-lg-start text-md-end text-start mt-md-0 mt-3"B>>' +
      '<"col-12 col-md-6 d-flex align-items-center justify-content-end flex-column flex-md-row pe-3 gap-md-3"f>' + '>t' + '<"row mx-2"' + '<"col-sm-12 col-md-6"i>' + '<"col-sm-12 col-md-6"p>' + '>',
      language: {
        sLengthMenu: '_MENU_',
        search: '',
        searchPlaceholder: 'Search Users'
      },
      buttons: [
        {
            text: '<i class="bx bx-plus me-md-1"></i><span class="d-md-inline-block d-none">Add New Users</span>',
            className: 'btn btn-primary',
            action: function (e, dt, button, config) {
                $('#addUsers').modal('show');
            }
        }
      ],    
    });

    // PENTING: Menjaga nomor urut (Kolom 0) tetap 1, 2, 3... meskipun header di-klik untuk sorting
    dt_customer.on('order.dt search.dt', function () {
        let i = 1;
        dt_customer.cells(null, 0, { search: 'applied', order: 'applied' }).every(function (cell) {
            this.data('<div class="text-center">' + (i++) + '</div>');
        });
    }).draw();
  }
});