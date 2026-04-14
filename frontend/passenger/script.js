document.getElementById("rideForm").addEventListener("submit", function (e) {
  e.preventDefault();

  const formData = new FormData(this);
  const alertBox = document.getElementById("alertMsg");

  fetch(this.action, {
    method: "POST",
    body: formData,
  })
    .then((response) => response.json())
    .then((data) => {
      if (data.status === "success") {
        alertBox.innerHTML = `<div class="alert alert-success">${data.message}</div>`;
        this.reset();
      } else {
        alertBox.innerHTML = `<div class="alert alert-danger">${data.message}</div>`;
      }
    })
    .catch((error) => {
      alertBox.innerHTML = `<div class="alert alert-danger">Something went wrong!</div>`;
    });
});
