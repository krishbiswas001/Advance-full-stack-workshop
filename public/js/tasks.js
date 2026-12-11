console.log("tasks.js loaded");

/* Uses helpers from fetch-utility.js: fetchHtml, fetchJson, sendRequest, debounce */

/* ---------------- Task 1: delete modal ---------------- */
const modal = document.getElementById("task-modal");
const modalTitle = modal.querySelector(".modal-header h2");
const modalBody = modal.querySelector(".modal-body");

// Open the modal and load the confirmation partial from the controller
async function openDeleteModal(button) {
    const id = button.dataset.id;

    modalTitle.textContent = "Confirm Deletion?";
    modalBody.innerHTML = "<p>Loading...</p>";
    modal.classList.add("open");

    try {
        modalBody.innerHTML = await fetchHtml(`/tasks/${id}/delete`);
    } catch {
        modalBody.innerHTML = "Failed to load content";
    }
}

// Close the modal: X button, Cancel button, or click on the dark background
document.addEventListener("click", (e) => {
    if (
        e.target.closest(".modal-close, [data-modal-close]") ||
        e.target === modal
    ) {
        modal.classList.remove("open");
    }
});

// Send the DELETE request without reloading the page
async function confirmDelete(button) {
    const id = button.dataset.id;

    button.disabled = true;
    button.textContent = "Deleting...";

    try {
        await sendRequest(`/tasks/${id}`, {
            method: "DELETE",
            headers: { Accept: "application/json" },
        });

        // Remove the row from the table and close the modal
        document
            .querySelector(`tbody button[data-id="${id}"]`)
            ?.closest("tr")
            .remove();
        modal.classList.remove("open");
    } catch (error) {
        console.error(error);
        alert("Could not delete the task. Please try again.");
    } finally {
        button.disabled = false;
        button.textContent = "Yes, Delete";
    }
}

/* ---------------- Task 2: debounced search ---------------- */
const searchInput = document.getElementById("search");
let controller = null; // AbortController of the request in flight

// Wait until the user stops typing for 300ms, then search
searchInput.addEventListener("input", debounce(searchTaskRequest, 300));

async function searchTaskRequest() {
    // Cancel the previous request before sending a new one
    if (controller) controller.abort();
    controller = new AbortController();

    const params = new URLSearchParams({ search: searchInput.value });

    try {
        const tasks = await fetchJson(`/tasks?${params}`, {
            signal: controller.signal,
        });
        renderTable(tasks);
    } catch (error) {
        if (error.name === "AbortError") return; // replaced by a newer request
        console.error(error);
    }
}

function renderTable(tasks) {
    const tbody = document.querySelector("table tbody");
    tbody.innerHTML = "";

    if (tasks.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="4">
                    <div class="empty-state">
                        <h3>No tasks found</h3>
                        <p>Try a different search term.</p>
                    </div>
                </td>
            </tr>
        `;
        return;
    }

    tasks.forEach((task) => {
        const row = document.createElement("tr");
        row.innerHTML = `
            <td><strong>${escapeHtml(task.title)}</strong></td>
            <td>
                <span class="badge badge-${escapeHtml(task.status)}">
                    ${escapeHtml(formatStatus(task.status))}
                </span>
            </td>
            <td>${task.due_date ? formatDate(task.due_date) : "Not set"}</td>
            <td>
                <div class="actions">
                    <a href="/tasks/${task.id}" class="btn btn-outline">View</a>
                    <a href="/tasks/${task.id}/edit" class="btn btn-secondary">Edit</a>
                    <button type="button" class="btn btn-danger" data-id="${task.id}" onclick="openDeleteModal(this)">
                        Delete
                    </button>
                </div>
            </td>
        `;
        tbody.appendChild(row);
    });
}

// "in_progress" -> "In progress"
function formatStatus(status) {
    const text = status.replace(/_/g, " ");
    return text.charAt(0).toUpperCase() + text.slice(1);
}

// "2026-11-30T00:00:00.000000Z" -> "Nov 30, 2026"
function formatDate(dateString) {
    const [year, month, day] = dateString.slice(0, 10).split("-").map(Number);
    return new Date(year, month - 1, day).toLocaleDateString("en-US", {
        month: "short",
        day: "2-digit",
        year: "numeric",
    });
}

// Prevent XSS, since task titles are user-provided
function escapeHtml(value) {
    const div = document.createElement("div");
    div.textContent = value ?? "";
    return div.innerHTML;
}