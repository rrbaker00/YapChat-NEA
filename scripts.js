//this function displays the login button on-click 
function login_redirect(){
    window.location.href = "index.html";
}

//this function re-directs the user to a sign-up page 
function signup_redirect(){
    window.location.href = "signup_page.html";
}

//this toggles the visability of the password
function password_toggle(){
    var x = document.getElementById('password')
    var y = document.getElementById('check_password')
    if(x.type === "password") {
        x.type = "text"
        y.type = "text"
    } else {
        x.type = "password"
        y.type = "password"
    }
}

function welcome_msg(){
    alert("Welcome to the website")
}