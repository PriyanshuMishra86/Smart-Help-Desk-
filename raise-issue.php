<?php

session_start();


include "partials/db_connect.php";

?>

<?php

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["subject"])) {

    $category = mysqli_real_escape_string($conn, $_POST["category"]);
    $subject = mysqli_real_escape_string($conn, $_POST["subject"]);
    $desc = mysqli_real_escape_string($conn, $_POST["desc"]);
    $priority = mysqli_real_escape_string($conn, $_POST["priority"]);
    $image = $_FILES["image"] ?? null;
    $destinationfile1 = '';

    if ($image && !empty($image['name'])) {
        $filename1 = $image['name'];
        $tmp_name1 = $image['tmp_name'];
        // Ensure clean filename
        $clean_name = preg_replace("/[^a-zA-Z0-9.]/", "", $filename1);
        $destinationfile1 = 'uploads/' . time() . '_' . $clean_name;
        move_uploaded_file($tmp_name1, $destinationfile1);
    }
    // kal insert karna hai database me.
    $sql = "INSERT INTO `issues`(`user_id`, `category`, `subject`, `description`, `priority`, `attachment`) VALUES ('$_SESSION[user_id]','$category','$subject','$desc','$priority','$destinationfile1')";

    $result = mysqli_query($conn, $sql);
    if (!$result) {
        $error_msg = mysqli_error($conn);
        $_SESSION['toast'] = ['type' => 'error', 'msg' => "Failed to raise ticket: $error_msg"];
        header("Location: raise-issue.php");
        exit;
    } else {
        // Successfull Message 
        $_SESSION['toast'] = ['type' => 'success', 'msg' => 'Ticket raised successfully!'];
        header("Location: student-dashboard.php");
        exit;
    }
}


?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Raise Issue - Smart Campus</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css?v=<?php echo time(); ?>">
    <style>
        /* Form Specific Styles */
        .form-container {
            max-width: 800px;
            margin: 0 auto;
        }

        .form-group {
            margin-bottom: 1.5rem;
            position: relative;
        }

        .form-label {
            position: absolute;
            left: 1rem;
            top: 1rem;
            color: var(--text-muted);
            pointer-events: none;
            transition: all 0.3s ease;
            background: transparent;
            padding: 0 0.25rem;
        }

        .form-input,
        .form-select,
        .form-textarea {
            width: 100%;
            padding: 1rem;
            padding-top: 1.5rem;
            /* Space for label */
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid var(--border-glass);
            border-radius: 0.75rem;
            color: var(--text-main);
            font-family: inherit;
            font-size: 1rem;
            transition: all 0.3s;
            outline: none;
        }

        .form-textarea {
            resize: vertical;
            min-height: 120px;
        }

        .form-input:focus,
        .form-select:focus,
        .form-textarea:focus,
        .form-input:not(:placeholder-shown),
        .form-textarea:not(:placeholder-shown) {
            background: rgba(255, 255, 255, 0.1);
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(79, 70, 229, 0.1);
        }

        /* Floating Label Logic */
        .form-input:focus~.form-label,
        .form-select:focus~.form-label,
        .form-textarea:focus~.form-label,
        .form-input:not(:placeholder-shown)~.form-label,
        .form-select:has(option:checked:not([value=""]))~.form-label,
        /* Experimental */
        .form-textarea:not(:placeholder-shown)~.form-label {
            top: -0.5rem;
            left: 0.75rem;
            font-size: 0.75rem;
            color: var(--primary);
            background: var(--bg-body);
            /* Should match background to hide line if needed, sticking to simple float */
            background: linear-gradient(to bottom, var(--bg-body) 50%, transparent 50%);
            /* Hacky fix for glass */
            font-weight: 600;
        }

        /* Fix for dark mode glass background on label needs transparency or solid match */
        [data-theme="dark"] .form-input:focus~.form-label,
        [data-theme="dark"] .form-input:not(:placeholder-shown)~.form-label {
            /* Background fix is tricky with glass, we'll just move it up and ensure text readability */
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.5);
        }

        /* File Upload */
        .file-upload-area {
            border: 2px dashed var(--border-glass);
            border-radius: 1rem;
            padding: 2rem;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            background: rgba(255, 255, 255, 0.02);
            position: relative;
            overflow: hidden;
        }

        .file-upload-area:hover {
            border-color: var(--primary);
            background: rgba(79, 70, 229, 0.05);
        }

        .file-upload-input {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            opacity: 0;
            cursor: pointer;
        }

        .upload-icon {
            font-size: 2.5rem;
            color: var(--text-muted);
            margin-bottom: 1rem;
            transition: transform 0.3s;
        }

        .file-upload-area:hover .upload-icon {
            transform: translateY(-5px);
            color: var(--primary);
        }

        /* Priority Colors */
        .priority-options {
            display: flex;
            gap: 1rem;
            margin-top: 0.5rem;
        }

        .priority-option {
            flex: 1;
        }

        .priority-input {
            display: none;
        }

        .priority-label {
            display: block;
            text-align: center;
            padding: 0.75rem;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid var(--border-glass);
            border-radius: 0.5rem;
            cursor: pointer;
            transition: all 0.2s;
            font-size: 0.9rem;
            font-weight: 500;
        }

        .priority-input:checked+.priority-label {
            transform: scale(0.98);
        }

        #p-low:checked+.priority-label {
            background: rgba(16, 185, 129, 0.2);
            border-color: #10b981;
            color: #10b981;
        }

        #p-medium:checked+.priority-label {
            background: rgba(245, 158, 11, 0.2);
            border-color: #f59e0b;
            color: #f59e0b;
        }

        #p-high:checked+.priority-label {
            background: rgba(239, 68, 68, 0.2);
            border-color: #ef4444;
            color: #ef4444;
        }

        /* Image Preview Styles */
        #preview-container {
            display: none;
            position: relative;
            width: 100%;
            height: 100%;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            z-index: 10;
        }

        #preview-image {
            max-width: 100%;
            max-height: 200px;
            border-radius: 0.5rem;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            object-fit: contain;
        }

        .remove-btn {
            position: absolute;
            top: -10px;
            right: -10px;
            background: #ef4444;
            color: white;
            border: none;
            border-radius: 50%;
            width: 32px;
            height: 32px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.3);
            z-index: 20;
        }

        .remove-btn:hover {
            transform: scale(1.1);
            background: #dc2626;
        }

        /* When preview is active, hide input */
        .file-upload-area.has-preview .file-upload-input {
            display: none;
        }
    </style>
</head>

<body>

    <div class="app-container">
        <!-- Sidebar -->
        <?php include './partials/sidebar.php'; ?>

        <main class="main-content">
            <nav class="top-navbar">
                <div class="mobile-toggle-wrapper" style="display: flex; align-items: center; gap: 1rem;">
                    <button class="icon-btn menu-toggle"><i class="fas fa-bars"></i></button>
                    <div class="page-title">
                        <h2 class="animate-fade-in">Raise New Issue</h2>
                        <p class="animate-fade-in-delay-1">Submit a ticket and get it resolved</p>
                    </div>
                </div>
                <div class="nav-actions animate-fade-in-delay-1">
                    <button class="icon-btn" id="theme-toggle"><i class="fas fa-moon"></i></button>
                    <div class="user-profile">
                        <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($_SESSION['user_name']); ?>&background=4f46e5&color=fff"
                            class="avatar">
                    </div>
                </div>
            </nav>

            <div class="form-container">
                <div class="glass-card animate-fade-in-delay-2">
                    <form id="issue-form" method="post" action="raise-issue.php" enctype="multipart/form-data">
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
                            <div class="form-group">
                                <input type="text" id="name" class="form-input" placeholder=" "
                                    value="<?php echo $_SESSION['user_name']; ?>" readonly>
                                <label for="name" class="form-label">Student Name</label>
                                <i class="fas fa-user-check"
                                    style="position: absolute; right: 1rem; top: 1.25rem; color: #10b981;"></i>
                            </div>
                            <div class="form-group">
                                <input type="email" id="email" class="form-input" placeholder=" "
                                    value="<?php echo $_SESSION['user_email']; ?>" readonly>
                                <label for="email" class="form-label">Email Address</label>
                                <i class="fas fa-check-circle"
                                    style="position: absolute; right: 1rem; top: 1.25rem; color: #10b981;"></i>
                            </div>
                        </div>

                        <input type="hidden" id="category" name="category" value="other">

                        <div class="form-group" style="position: relative;">
                            <input type="text" id="subject" class="form-input" name="subject" placeholder=" " required autocomplete="off">
                            <label for="subject" class="form-label">Issue Subject</label>
                            
                            <!-- Suggestions Container -->
                            <div id="duplicate-suggestions" class="glass" style="display: none; position: absolute; top: 100%; left: 0; right: 0; z-index: 100; margin-top: 0.5rem; padding: 1rem; border-radius: 0.75rem; border: 1px solid rgba(255, 255, 255, 0.1);">
                                <h4 style="margin-bottom: 0.5rem; color: var(--primary-color); display: flex; align-items: center; gap: 0.5rem;">
                                    <i class="fas fa-lightbulb"></i> Possible Duplicates Found
                                </h4>
                                <p style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 1rem;">Looks like someone else might have already reported this! You can upvote their ticket instead of creating a new one.</p>
                                <div id="duplicates-list" style="display: flex; flex-direction: column; gap: 0.5rem;">
                                    <!-- Duplicates injected here by JS -->
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <textarea id="desc" class="form-textarea" name="desc" placeholder=" " required></textarea>
                            <label for="desc" class="form-label">Detailed Description</label>
                        </div>

                        <input type="hidden" id="priority" name="priority" value="medium">

                        <div class="form-group">
                            <div class="file-upload-area" id="drop-zone">
                                <input type="file" name="image" id="file-input" class="file-upload-input" accept="image/*,.pdf">
                                
                                <div id="upload-prompt">
                                    <div class="upload-icon"><i class="fas fa-cloud-upload-alt"></i></div>
                                    <h4 style="margin-bottom: 0.5rem;">Drag & Drop files here</h4>
                                    <p style="color: var(--text-muted); font-size: 0.9rem;">or click to browse (Images, PDF)</p>
                                </div>

                                <div id="preview-container">
                                    <img id="preview-image" src="" alt="Image Preview">
                                    <button type="button" class="remove-btn" id="remove-file-btn" title="Remove image">
                                        <i class="fas fa-times"></i>
                                    </button>
                                    <p id="file-name" style="margin-top: 0.5rem; color: var(--text-main); font-size: 0.9rem; word-break: break-all; background: rgba(0,0,0,0.5); padding: 2px 8px; border-radius: 4px;"></p>
                                </div>
                            </div>
                        </div>

                        <div style="display: flex; gap: 1rem; margin-top: 2rem;">
                            <button type="submit" name="submit" id="submit-btn" class="btn-primary" style="flex: 1; justify-content: center;">
                                <i class="fas fa-paper-plane"></i> <span id="submit-text">Submit Ticket</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            <footer class="footer">
                <div class="footer-content">
                    <span class="footer-brand">&copy; 2024 Smart Campus Helpdesk</span>
                    <div class="footer-links">
                        <a href="#" class="footer-link">Privacy Policy</a>
                        <a href="#" class="footer-link">Terms</a>
                        <a href="#" class="footer-link">Support</a>
                    </div>
                </div>
            </footer>

        </main>
    </div>

    <script src="js/script.js"></script>
    <script>
        // File Upload Preview Logic
        const dropZone = document.getElementById('drop-zone');
        const fileInput = document.getElementById('file-input');
        const uploadPrompt = document.getElementById('upload-prompt');
        const previewContainer = document.getElementById('preview-container');
        const previewImage = document.getElementById('preview-image');
        const fileNameDisplay = document.getElementById('file-name');
        const removeBtn = document.getElementById('remove-file-btn');

        // Handle File Selection
        fileInput.addEventListener('change', function(e) {
            handleFiles(this.files);
        });

        // Handle Drag & Drop events
        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
            dropZone.addEventListener(eventName, preventDefaults, false);
        });

        function preventDefaults(e) {
            e.preventDefault();
            e.stopPropagation();
        }

        ['dragenter', 'dragover'].forEach(eventName => {
            dropZone.addEventListener(eventName, () => dropZone.style.borderColor = 'var(--primary)', false);
        });

        ['dragleave', 'drop'].forEach(eventName => {
            dropZone.addEventListener(eventName, () => dropZone.style.borderColor = 'var(--border-glass)', false);
        });

        dropZone.addEventListener('drop', handleDrop, false);

        function handleDrop(e) {
            const dt = e.dataTransfer;
            const files = dt.files;
            
            if (files.length) {
                fileInput.files = files; // Update input files
                handleFiles(files);
            }
        }

        function handleFiles(files) {
            if (files.length > 0) {
                const file = files[0];
                
                // Show file name
                fileNameDisplay.textContent = file.name;

                // If image, show preview
                if (file.type.startsWith('image/')) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        previewImage.src = e.target.result;
                        previewImage.style.display = 'block';
                        showPreviewUI();
                    }
                    reader.readAsDataURL(file);
                } else {
                    // For PDF or other files, verify icon or just text
                    previewImage.style.display = 'none'; // Hide img tag if not image
                    showPreviewUI();
                }
            }
        }

        function showPreviewUI() {
            uploadPrompt.style.display = 'none';
            previewContainer.style.display = 'flex';
            dropZone.classList.add('has-preview'); // Hides input via CSS to prevent clicking it again easily, enables Remove btn click
        }

        // Handle Remove Button
        removeBtn.addEventListener('click', function(e) {
            e.preventDefault(); // Stop form submission if inside form
            e.stopPropagation();
            
            // Clear input
            fileInput.value = '';
            
            // Reset UI
            previewImage.src = '';
            previewContainer.style.display = 'none';
            uploadPrompt.style.display = 'block';
            dropZone.classList.remove('has-preview');
        });

        /* =======================================================
           AI Auto-Categorization Logic
           This code intercepts the form submission and uses Gemini
           to automatically detect the category and priority!
           ======================================================= */
        const issueForm = document.getElementById('issue-form');
        const submitBtn = document.getElementById('submit-btn');
        const submitText = document.getElementById('submit-text');
        const categoryInput = document.getElementById('category');
        const priorityInput = document.getElementById('priority');

        if (issueForm) {
            issueForm.addEventListener('submit', async function(e) {
                // 1. Check if we already analyzed it. If yes, let the form submit normally to PHP.
                if (submitBtn.getAttribute('data-analyzed') === 'true') {
                    return; 
                }
                
                // 2. Stop the form from submitting right now
                e.preventDefault();
                
                // 3. Get the text the student typed
                const subject = document.getElementById('subject').value;
                const desc = document.getElementById('desc').value;
                
                // 4. Get the API Key from browser storage (saved via Admin Panel)
                const apiKey = localStorage.getItem('gemini_api_key');
                
                // 5. Fallback: If no API key is found, just use the defaults (other/medium)
                if (!apiKey) {
                    showToast("Something Went Wrong! Please Try Again", "error");
                    return;
                }

                // 6. Update the button UI so the student knows AI is thinking
                submitBtn.disabled = true;
                submitBtn.style.opacity = '0.7';
                submitText.innerHTML = 'AI is analyzing... <i class="fas fa-circle-notch fa-spin"></i>';

                try {
                    // 7. Tell Gemini exactly what we want
                    const prompt = `Analyze this campus issue ticket. 
Subject: "${subject}"
Description: "${desc}"
You must categorize this issue into exactly one of these 5 categories: "academic", "facility", "wifi", "hostel", "other".
You must also assign a priority of exactly one of these 3 levels: "low", "medium", "high".

Reply ONLY with a raw JSON object containing the keys "category" and "priority". Example: {"category": "wifi", "priority": "high"}`;

                    // 8. Call Gemini (This function is in js/script.js)
                    const responseText = await callGeminiAPI(apiKey, prompt, false);
                    
                    // 9. Clean up the response just in case Gemini added markdown
                    let cleanJson = responseText.replace(/```json/gi, '').replace(/```/g, '').trim();
                    const result = JSON.parse(cleanJson);
                    
                    // 10. Populate the hidden HTML inputs with Gemini's choices
                    if (result.category) categoryInput.value = result.category.toLowerCase();
                    if (result.priority) priorityInput.value = result.priority.toLowerCase();
                    
                    // Instantly submit the form so PHP handles the "Ticket Raised Successfully" toast
                    submitBtn.setAttribute('data-analyzed', 'true');
                    HTMLFormElement.prototype.submit.call(issueForm);
                    return;
                    
                } catch (error) {
                    console.error("AI Categorization failed:", error);
                    showToast("Something Went Wrong! Please Try Again", "error");
                    
                    // Re-enable the button so they can try again
                    submitBtn.disabled = false;
                    submitBtn.style.opacity = '1';
                    submitText.innerHTML = '<i class="fas fa-paper-plane"></i> Submit Ticket';
                    return;
                }
            });
        }

        // --- Smart Duplicate Prevention (Live Search) ---
        const subjectInput = document.getElementById('subject');
        const suggestionsBox = document.getElementById('duplicate-suggestions');
        const duplicatesList = document.getElementById('duplicates-list');
        let debounceTimer;

        if (subjectInput) {
            subjectInput.addEventListener('input', function() {
                clearTimeout(debounceTimer);
                const query = this.value.trim();
                
                if (query.length < 4) {
                    suggestionsBox.style.display = 'none';
                    return;
                }
                
                debounceTimer = setTimeout(async () => {
                    try {
                        const response = await fetch(`api_check_duplicates.php?q=${encodeURIComponent(query)}`);
                        const result = await response.json();
                        
                        if (result.status === 'success' && result.data.length > 0) {
                            duplicatesList.innerHTML = '';
                            result.data.forEach(ticket => {
                                const div = document.createElement('div');
                                div.style.cssText = 'background: rgba(255,255,255,0.05); padding: 0.75rem; border-radius: 0.5rem; display: flex; justify-content: space-between; align-items: center; border: 1px solid rgba(255,255,255,0.05);';
                                div.innerHTML = `
                                    <div style="flex: 1; overflow: hidden; padding-right: 0.5rem;">
                                        <div style="font-weight: 500; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">${ticket.subject}</div>
                                        <div style="font-size: 0.75rem; color: var(--text-muted);"><span style="text-transform: capitalize;">${ticket.category}</span> • <i class="fas fa-arrow-up" style="color: var(--primary-color);"></i> ${ticket.upvotes} upvotes</div>
                                    </div>
                                    <button type="button" onclick="upvoteTicket(${ticket.id})" class="btn-primary" style="padding: 0.4rem 0.8rem; font-size: 0.8rem; border-radius: 0.5rem; display: flex; align-items: center; gap: 0.4rem; white-space: nowrap; flex-shrink: 0;">
                                        <i class="fas fa-arrow-up"></i> Upvote
                                    </button>
                                `;
                                duplicatesList.appendChild(div);
                            });
                            suggestionsBox.style.display = 'block';
                        } else {
                            suggestionsBox.style.display = 'none';
                        }
                    } catch (err) {
                        console.error('Failed to fetch duplicates', err);
                    }
                }, 500); // 500ms delay
            });
            
            // Hide suggestions if clicked outside
            document.addEventListener('click', function(e) {
                if (!subjectInput.contains(e.target) && !suggestionsBox.contains(e.target)) {
                    suggestionsBox.style.display = 'none';
                }
            });
        }
        
        window.upvoteTicket = async function(issueId) {
            try {
                const formData = new FormData();
                formData.append('issue_id', issueId);
                
                const response = await fetch('api_upvote_ticket.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                if (result.status === 'success') {
                    window.location.href = 'student-dashboard.php';
                } else {
                    showToast(result.message, 'error');
                }
            } catch (err) {
                showToast('Failed to upvote ticket.', 'error');
            }
        };
    </script>
    <?php include 'partials/toast.php'; ?>
</body>

</html>