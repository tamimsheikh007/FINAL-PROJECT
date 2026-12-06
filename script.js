function showError(message)
{
    var box = document.getElementById("js-error");
    box.innerText = message;
    box.style.display = "block";
    return false;
}
function validateRegister() 
{
    var name = document.getElementById("name").value.trim();
    var studentId = document.getElementById("student_id").value.trim();
    var email = document.getElementById("email").value.trim();
    var password = document.getElementById("password").value;
    var confirmPassword = document.getElementById("confirm_password").value;

    if (name == "" || studentId == "" || email == "" || password == "") 
    {
        return showError("Please fill in all the fields.");
    }
    if (email.indexOf("@") == -1 || email.indexOf(".") == -1) 
    {
        return showError("Please enter a valid email address.");
    }
    // shudhu university er email diye register kora jabe
    var domain = "@uttarauniversity.edu.bd";
    var lowerEmail = email.toLowerCase();
    if (!lowerEmail.endsWith(domain))
    {
        return showError("Please use your university email (example: name@uttarauniversity.edu.bd).");
    }
    // @ er age kono ekta valid username thakte hobe
    var username = lowerEmail.substring(0, lowerEmail.length - domain.length);
    if (username == "" || /[\s@]/.test(username))
    {
        return showError("Please enter a valid username before @uttarauniversity.edu.bd.");
    }
    if (password.length < 6) 
    {
        return showError("Password must be at least 6 characters.");
    }
    if (password != confirmPassword) 
    {
        return showError("Passwords do not match.");
    }
    return true;
}

function validateComplaint() 
{
    var title = document.getElementById("title").value.trim();
    var location = document.getElementById("location").value.trim();
    var description = document.getElementById("description").value.trim();

    if (title == "" || location == "" || description == "") 
    {
        return showError("Please fill in all the fields.");
    }
    if (description.length < 10) 
    {
        return showError("Description must be at least 10 characters.");
    }
    return true;
}

function validateAdmin() 
{
    var username = document.getElementById("username").value.trim();
    var password = document.getElementById("password").value;
    var confirmPassword = document.getElementById("confirm_password").value;

    if (username == "" || password == "" || confirmPassword == "") 
    {
        return showError("Please fill in all the fields.");
    }
    if (username.length < 3) 
    {
        return showError("Username must be at least 3 characters.");
    }
    if (password.length < 6) 
    {
        return showError("Password must be at least 6 characters.");
    }
    if (password != confirmPassword) 
    {
        return showError("Passwords do not match.");
    }
    return true;
}


// ---------- layout er choto choto kaj ----------

// mobile e admin sidebar khola / bondho
function toggleSidebar()
{
    document.body.classList.toggle("sidebar-open");
}

// mobile e navbar menu khola / bondho
function toggleMenu()
{
    document.getElementById("menu").classList.toggle("show");
}

// dashboard er "New Update" banner bondho kora
function closeBanner()
{
    document.getElementById("update-banner").style.display = "none";
}
