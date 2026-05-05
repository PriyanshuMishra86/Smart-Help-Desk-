// Shared UI Logic

document.addEventListener("DOMContentLoaded", () => {
  // 1. Sidebar Active State & Mobile Toggle
  const currentPath =
    window.location.pathname.split("/").pop() || "student-dashboard.html";
  const navItems = document.querySelectorAll(".nav-item a");

  navItems.forEach((link) => {
    // Simple check to see if the link href ends with the current page filename
    const href = link.getAttribute("href");
    if (
      href === currentPath ||
      (currentPath === "student-dashboard.html" &&
        href === "student-dashboard.html")
    ) {
      link.parentElement.classList.add("active");
    } else {
      link.parentElement.classList.remove("active");
    }
  });

  // Mobile Menu Toggle
  const menuBtn = document.querySelector(".menu-toggle");
  const sidebar = document.querySelector(".sidebar");
  if (menuBtn && sidebar) {
    menuBtn.addEventListener("click", () => {
      sidebar.classList.toggle("open");
    });

    // Close sidebar when clicking outside on mobile
    document.addEventListener("click", (e) => {
      if (
        window.innerWidth <= 768 &&
        !sidebar.contains(e.target) &&
        !menuBtn.contains(e.target) &&
        sidebar.classList.contains("open")
      ) {
        sidebar.classList.remove("open");
      }
    });
  }

  // 2. Dark/Light Mode Toggle
  const themeToggle = document.getElementById("theme-toggle");
  const body = document.body;
  const icon = themeToggle ? themeToggle.querySelector("i") : null;

  // Check saved theme
  const savedTheme = localStorage.getItem("theme") || "light";
  body.setAttribute("data-theme", savedTheme);
  updateThemeIcon(savedTheme);

  if (themeToggle) {
    themeToggle.addEventListener("click", () => {
      const currentTheme = body.getAttribute("data-theme");
      const newTheme = currentTheme === "light" ? "dark" : "light";

      body.setAttribute("data-theme", newTheme);
      localStorage.setItem("theme", newTheme);
      updateThemeIcon(newTheme);
    });
  }

  function updateThemeIcon(theme) {
    if (!icon) return;
    if (theme === "dark") {
      icon.classList.remove("fa-moon");
      icon.classList.add("fa-sun");
    } else {
      icon.classList.remove("fa-sun");
      icon.classList.add("fa-moon");
    }
  }

  // 3. Smooth Reveals
  const observerOptions = {
    threshold: 0.1,
  };

  const observer = new IntersectionObserver((entries) => {
    entries.forEach((entry) => {
      if (entry.isIntersecting) {
        entry.target.classList.add("animate-fade-in");
        observer.unobserve(entry.target);
      }
    });
  }, observerOptions);

  document.querySelectorAll(".glass-card").forEach((el) => {
    el.style.opacity = "0"; // Initial state for animation
    observer.observe(el);
  });
});

// Helper: Toast Notification
function showToast(message, type = "success") {
  // Create toast container if needed
  let container = document.getElementById("toast-container");
  if (!container) {
    container = document.createElement("div");
    container.id = "toast-container";
    container.style.cssText = `
            position: fixed;
            bottom: 20px;
            right: 20px;
            z-index: 1000;
            display: flex;
            flex-direction: column;
            gap: 10px;
        `;
    document.body.appendChild(container);
  }

  const toast = document.createElement("div");
  toast.className = "glass";
  toast.style.cssText = `
        padding: 1rem 1.5rem;
        border-radius: 0.75rem;
        color: var(--text-main);
        min-width: 300px;
        display: flex;
        align-items: center;
        gap: 10px;
        box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1);
        transform: translateX(100%);
        transition: transform 0.3s cubic-bezier(0.16, 1, 0.3, 1);
        border-left: 4px solid ${type === "success" ? "#10b981" : "#ef4444"};
    `;

  const icon =
    type === "success"
      ? '<i class="fas fa-check-circle" style="color: #10b981"></i>'
      : '<i class="fas fa-exclamation-circle" style="color: #ef4444"></i>';

  toast.innerHTML = `
        ${icon}
        <span style="font-weight: 500">${message}</span>
    `;

  container.appendChild(toast);

  // Animate in
  requestAnimationFrame(() => {
    toast.style.transform = "translateX(0)";
  });

  // Remove after 3s
  setTimeout(() => {
    toast.style.transform = "translateX(100%)";
    toast.addEventListener("transitionend", () => {
      toast.remove();
      if (container.childNodes.length === 0) {
        container.remove();
      }
    });
  }, 3000);
}

/* =========================================
   Login Page Logic
   ========================================= */
function switchTab(type, btnElement) {
  // Buttons
  document
    .querySelectorAll(".tab-btn")
    .forEach((btn) => btn.classList.remove("active"));
  if (btnElement) {
    btnElement.classList.add("active");
  }

  // Forms
  document
    .querySelectorAll(".form-content")
    .forEach((form) => form.classList.remove("active"));
  const targetForm = document.getElementById(`${type}-form`);
  if (targetForm) targetForm.classList.add("active");
}

function handleLogin(e, type) {
  e.preventDefault();
  const btn = e.target.querySelector("button");
  const originalText = btn.innerHTML;

  btn.innerHTML =
    '<i class="fas fa-circle-notch fa-spin"></i> Authenticating...';
  btn.style.opacity = "0.7";

  setTimeout(() => {
    if (type === "student") {
      window.location.href = "student-dashboard.html";
    } else {
      window.location.href = "admin.html";
    }
    // Reset button (optional, but good practice if nav fails)
    btn.innerHTML = originalText;
    btn.style.opacity = "1";
  }, 1500);
}

/* =========================================
   Admin Students Page Logic
   ========================================= */
function openModal() {
  const modal = document.getElementById("addStudentModal");
  if (modal) modal.classList.add("open");
}

function closeModal() {
  const modal = document.getElementById("addStudentModal");
  if (modal) modal.classList.remove("open");
}

function openEditModal(userId, userName, userEmail, department, year) {
  const modal = document.getElementById("editStudentModal");
  if (modal) {
    document.getElementById("edit_user_id").value = userId;
    document.getElementById("edit_user_name").value = userName;
    document.getElementById("edit_user_email").value = userEmail;
    document.getElementById("edit_department").value = department;
    document.getElementById("edit_year").value = year;
    modal.classList.add("open");
  }
}

function closeEditModal() {
  const modal = document.getElementById("editStudentModal");
  if (modal) modal.classList.remove("open");
}

function openDeleteModal(userId) {
  const modal = document.getElementById("deleteStudentModal");
  if (modal) {
    document.getElementById("delete_user_id").value = userId;
    modal.classList.add("open");
  }
}

function closeDeleteModal() {
  const modal = document.getElementById("deleteStudentModal");
  if (modal) modal.classList.remove("open");
}

/* =========================================
   Admin Settings Logic
   ========================================= */
function saveSettings() {
  const apiKeyInput = document.getElementById("gemini-api-key");
  const collegeUrlInput = document.getElementById("college-url");

  if (apiKeyInput) {
    const apiKey = apiKeyInput.value.trim();
    if (apiKey) {
      localStorage.setItem("gemini_api_key", apiKey);
    }
  }

  if (collegeUrlInput) {
    const url = collegeUrlInput.value.trim();
    // Allow empty URL to clear setting if user wants
    localStorage.setItem("college_url", url);
  }

  showToast("Settings saved successfully!");
}

function loadSettings() {
  const apiKeyInput = document.getElementById("gemini-api-key");
  const collegeUrlInput = document.getElementById("college-url");

  if (apiKeyInput) {
    const savedKey = localStorage.getItem("gemini_api_key");
    if (savedKey) apiKeyInput.value = savedKey;
  }

  if (collegeUrlInput) {
    const savedUrl = localStorage.getItem("college_url");
    if (savedUrl) collegeUrlInput.value = savedUrl;
  }
}

// Load settings on page load
document.addEventListener("DOMContentLoaded", loadSettings);

/* =========================================
   Chatbot Logic
   ========================================= */
const chatBox = document.getElementById("chat-box");

function addMessage(text, sender, isLoading = false) {
  if (!chatBox) return;

  const div = document.createElement("div");
  div.className = `message ${sender}`;
  const id = "msg-" + Date.now();
  div.id = id;

  const avatar =
    sender === "bot"
      ? '<i class="fas fa-robot"></i>'
      : '<i class="fas fa-user"></i>';

  let content = text;
  if (isLoading) {
    content = `
        <div class="typing-indicator">
            <span></span><span></span><span></span>
        </div>`;
  }

  div.innerHTML = `
        <div class="message-avatar">${avatar}</div>
        <div class="message-content">${content}</div>
    `;

  chatBox.appendChild(div);
  chatBox.scrollTop = chatBox.scrollHeight;
  return id;
}

function updateMessage(id, text) {
  const msg = document.getElementById(id);
  if (msg) {
    const contentDiv = msg.querySelector(".message-content");
    // Parse markdown if marked is available, otherwise just text
    if (typeof marked !== "undefined") {
      contentDiv.innerHTML = marked.parse(text);
    } else {
      contentDiv.textContent = text; // Fallback
    }
  }
}

async function callGeminiAPI(apiKey, prompt, useSearch = false) {
  // Using gemini-2.5-flash as verified by user's python test
  const url = `https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key=${apiKey}`;

  console.log("Calling API...", url);

  try {
    const payload = {
      contents: [
        {
          parts: [
            {
              text: prompt,
            },
          ],
        },
      ]
    };

    // Add Google Search grounding if requested
    if (useSearch) {
      payload.tools = [
        {
          googleSearch: {}
        }
      ];
    }

    let retries = 2;
    while (retries >= 0) {
      const response = await fetch(url, {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
        },
        body: JSON.stringify(payload),
      });

      if (!response.ok) {
        const errorData = await response.json().catch(() => ({}));
        
        // If it's a 503 (Overloaded) or 429 (Rate Limit) and we have retries left
        if ((response.status === 503 || response.status === 429) && retries > 0) {
          console.warn(`API Overloaded (${response.status}). Retrying in 2 seconds...`);
          await new Promise(resolve => setTimeout(resolve, 2000));
          retries--;
          continue;
        }

        console.error("API Error Response:", errorData);
        throw new Error(
          `API Error: ${response.status} - ${errorData.error?.message || response.statusText}`,
        );
      }

      const data = await response.json();

      if (!data.candidates || data.candidates.length === 0) {
        throw new Error("No response candidates returned from API.");
      }

      return data.candidates[0].content.parts[0].text;
    }
  } catch (e) {
    console.error("Fetch failed:", e);
    throw e;
  }
}

async function handleChat() {
  const input = document.getElementById("user-input");
  if (!input) return;

  const message = input.value.trim();
  if (!message) return;

  // Check API Key
  const apiKey = localStorage.getItem("gemini_api_key");
  if (!apiKey) {
    addMessage(
      "Please configure your Gemini API Key in the Admin Settings panel.",
      "bot",
    );
    return;
  }

  // Get College URL Context
  const collegeUrl = localStorage.getItem("college_url");
  let finalPrompt = message;
  let useSearch = false;

  if (collegeUrl) {
    useSearch = true;
    finalPrompt = `You are a helpful and professional AI assistant for the university at ${collegeUrl}.
Your goal is to answer the user's question accurately. You have access to Google Search. 
IMPORTANT INSTRUCTIONS:
1. Try to find the answer on the university website by searching for information related to the user's query.
2. If the user's question is unrelated to the university or student matters, you may politely decline or answer briefly.
3. Be friendly, accurate, and format your response smoothly. Formatting like markdown bullet points is welcome!

User Question: ${message}`;
  }

  // User Message
  addMessage(message, "user");
  input.value = "";

  // Bot Loading
  const loadingId = addMessage("Thinking...", "bot", true);

  try {
    const responseText = await callGeminiAPI(apiKey, finalPrompt, useSearch);
    updateMessage(loadingId, responseText);
  } catch (error) {
    console.error(error);
    // Show the actual error message to the user for debugging
    updateMessage(
      loadingId,
      `Something Went Wrong.... Pls Check Your Internet Connection.`,
    );
  }
}

// Add Enter key support
document.addEventListener("DOMContentLoaded", () => {
  const chatInput = document.getElementById("user-input");
  if (chatInput) {
    chatInput.addEventListener("keypress", (e) => {
      if (e.key === "Enter") {
        handleChat();
      }
    });
  }
});
