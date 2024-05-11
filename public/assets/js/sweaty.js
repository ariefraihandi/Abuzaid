// Menampilkan SweetAlert berdasarkan respons
function showSweetAlert(response) {
    Swal.fire({
        icon: response.success ? 'success' : 'error',
        title: response.title,
        text: response.message,
    });
  }
  