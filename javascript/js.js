function buscarViagens() {
    let origem = document.getElementById("origem").value;
    let destino = document.getElementById("destino").value;

    if (!origem || !destino) {
        alert("Por favor, selecione a origem e o destino.");
        return;
    }
    if (origem === destino) {
        alert("A origem e o destino não podem ser iguais.");
        return;
    }

    alert(`Buscando viagens de ${origem} para ${destino}...`);
}
