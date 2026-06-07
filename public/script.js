const list = document.querySelector("#customers");
const summary = document.querySelector("#summary");
const form = document.querySelector("#filters");
const previous = document.querySelector("#previous");
const next = document.querySelector("#next");

let page = 1;
const limit = 12;

async function loadCustomers() {
  const formData = new FormData(form);
  const params = new URLSearchParams({ page, limit });

  for (const [key, value] of formData.entries()) {
    if (value.trim()) params.set(key, value.trim());
  }

  summary.textContent = "Loading customers...";
  previous.disabled = true;
  next.disabled = true;

  try {
    const response = await fetch(`/api/customers?${params}`);
    const payload = await response.json();
    if (!response.ok) throw new Error(payload.error || "Unable to load customers");
    renderCustomers(payload);
  } catch (error) {
    list.innerHTML = "";
    summary.textContent = error.message;
  }
}

function renderCustomers(payload) {
  const { data, meta } = payload;
  list.innerHTML = data
    .map(
      (customer) => `
        <li class="customer-card">
          <div>
            <h2>${escapeHtml(customer.first_name)} ${escapeHtml(customer.last_name)}</h2>
            <p>${display(customer.title)} at ${display(customer.company)}</p>
          </div>
          <dl>
            <div><dt>Email</dt><dd><a href="mailto:${escapeAttribute(customer.email)}">${escapeHtml(customer.email)}</a></dd></div>
            <div><dt>City</dt><dd>${display(customer.city)}</dd></div>
            <div><dt>IP</dt><dd>${display(customer.ip_address)}</dd></div>
          </dl>
        </li>
      `
    )
    .join("");

  summary.textContent = meta.total
    ? `Showing page ${meta.page} of ${meta.total_pages} (${meta.total} customers)`
    : "No customers match those filters";
  previous.disabled = !meta.has_previous;
  next.disabled = !meta.has_next;
}

function display(value) {
  const text = String(value ?? "").trim();
  return text ? escapeHtml(text) : "Not provided";
}

function escapeHtml(value) {
  return String(value ?? "").replace(/[&<>"']/g, (char) => ({
    "&": "&amp;",
    "<": "&lt;",
    ">": "&gt;",
    '"': "&quot;",
    "'": "&#39;",
  })[char]);
}

function escapeAttribute(value) {
  return escapeHtml(value).replace(/`/g, "&#96;");
}

form.addEventListener("submit", (event) => {
  event.preventDefault();
  page = 1;
  loadCustomers();
});

previous.addEventListener("click", () => {
  page = Math.max(1, page - 1);
  loadCustomers();
});

next.addEventListener("click", () => {
  page += 1;
  loadCustomers();
});

loadCustomers();
