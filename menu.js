function hitung() {
  let banyak = 0;
  let total = 0;

  document.querySelectorAll(".item").forEach(function (item) {
    const jumlah = Number(item.querySelector("input").value);
    banyak += jumlah;
    total += jumlah * Number(item.dataset.harga);
    item.classList.toggle("dipilih", jumlah > 0);
  });

  document.getElementById("banyak").textContent = banyak + " item";
  document.getElementById("total").textContent = "Rp " + total.toLocaleString("id-ID");
  document.getElementById("kirim").disabled = banyak === 0;
}

document.querySelectorAll("[data-ubah]").forEach(function (tombol) {
  tombol.addEventListener("click", function () {
    const input = tombol.parentElement.querySelector("input");
    const baru = Number(input.value) + Number(tombol.dataset.ubah);
    input.value = Math.min(20, Math.max(0, baru));
    hitung();
  });
});

hitung();