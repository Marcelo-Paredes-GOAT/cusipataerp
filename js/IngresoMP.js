// --- Navegación entre pasos ---
const steps = document.querySelectorAll(".invmp-step");
let currentStep = 0;

const showStep = (index) => {
  steps.forEach((step, i) => {
    step.classList.toggle("active", i === index);
  });
};

document.getElementById("next-1").onclick = () => {
  currentStep = 1;
  showStep(currentStep);
};

document.getElementById("next-2").onclick = () => {
  currentStep = 2;
  showStep(currentStep);
};

document.getElementById("back-2").onclick = () => {
  currentStep = 0;
  showStep(currentStep);
};

document.getElementById("back-3").onclick = () => {
  currentStep = 1;
  showStep(currentStep);
};

// --- Buscar proveedor ---
document.getElementById("btnBuscarProveedor").addEventListener("click", async () => {
  const codigo = document.getElementById("codigo_proveedor").value.trim();
  const tablaBody = document.querySelector("#tablaProveedor tbody");

  if (!codigo) {
    alert("Por favor, ingrese un código de proveedor.");
    return;
  }

  try {
    const response = await fetch(`../../Controlador/buscarProveedor.php?codigo=${codigo}`);
    const data = await response.json();

    if (data.success) {
      const { ID_PROVEEDOR, RAZONSOCIAL } = data.proveedor;
      tablaBody.innerHTML = `
        <tr>
          <td style="padding: 8px 20px; text-align: center;">${ID_PROVEEDOR}</td>
          <td style="padding: 8px 20px;">${RAZONSOCIAL}</td>
        </tr>
      `;
    } else {
      tablaBody.innerHTML = `
        <tr>
          <td colspan="2" style="color: red; text-align: center; padding: 10px;">
            ${data.message}
          </td>
        </tr>
      `;
    }
  } catch (error) {
    tablaBody.innerHTML = `
      <tr>
        <td colspan="2" style="color: red; text-align: center; padding: 10px;">
          Error al conectar con el servidor
        </td>
      </tr>
    `;
  }
});
