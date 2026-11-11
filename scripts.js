function login_redirect(){
    window.location.href = "index.html";
}

//this function re-directs the user to a sign-up page 
function signup_redirect(){
    window.location.href = "signup_page.html";
}

//this toggles the visibility of the password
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

// Function to handle adding a friend
function accept_friend(request_id) {
    fetch("accept_friend.php", {
    method: "POST",
    headers: {
        "content-type": "application/x-www-form-urlencoded",
    },
            body: "request_id=" + encodeURIComponent(request_id),
    })
        .then(response => response.text())
    .then(data => {
            console.log(data);
            location.reload();
        })
        .catch(error => {
            console.error('Error adding friend:', error);
        })
}
//allows users to remove a friend
function removeFriend(request_id) {
    if (!request_id) {
        console.error("Error: request_id is undefined");
        return;
    }

    fetch("remove_friend.php", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: `request_id=${encodeURIComponent(request_id)}`
    })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                console.log("Friend request rejected successfully:", data.success);
                location.reload(); // Reload to update the friend request list
            } else {
                console.error("Error:", data.error);
            }
        })
        .catch(error => {
            console.error("Error rejecting friend request:", error);
        });
}



//displays contacts when clicked
function menu() {
    const friendsListContainer = document.getElementById('friends-list');
    const currentDisplay = friendsListContainer.style.display;

    if (currentDisplay === 'none' || currentDisplay === '') {
        friendsListContainer.style.display = 'block';
        fetchFriendsList();  // Fetch friends each time menu is opened
    } else {
        friendsListContainer.style.display = 'none';
    }
}

//fetches friends for user from DB when called
function fetchFriendsList() {
    fetch("fetch_friends.php")
        .then(response => response.json())
        .then(data => {
            console.log('Friends fetched:', data.friends);  // Debugging output
            updateFriendsListUI(data);
        })
        .catch(error => {
            console.error('Error fetching friends:', error);
        });
}
//updates the friends list inside the contacts window
function updateFriendsListUI(data) {
    console.log('Updating friends list:', data.friends);  // Debugging output

    const list = document.querySelector('.friends-list');
    list.innerHTML = ''; // Clear existing items

    if (data.friends.length === 0) {
        list.innerHTML = '<li>No friends found.</li>';
        return;
    }

    data.friends.forEach(friend => {
        // Create the friend list item
        const item = document.createElement('li');
        item.className = 'friend-item';
        item.setAttribute('data-friend-id', friend.user_id);
        item.textContent = friend.username;

        // Add a chat button
        const chatButton = document.createElement('button');
        chatButton.textContent = 'Message';
        chatButton.onclick = () => openChat(friend);

        // Add a remove button (ONLY passing request_id)
        const removeButton = document.createElement('button');
        removeButton.textContent = 'Remove';
        removeButton.onclick = () => removeFriend(friend.request_id);

        // Append buttons to the item
        item.appendChild(chatButton);
        item.appendChild(removeButton);

        // Append the item to the list
        list.appendChild(item);
    });
}

//opends the chat for the selected user
async function openChat(friend) {
    const chatArea = document.getElementById('chatArea');
    const chatHeader = document.getElementById('currentFriendTitle');

    // Save the current chat's group_id
    currentChatGroupId = friend.group_id;

    // Update the chat title
    chatHeader.textContent = `Chat with ${friend.username}`;

    // Clear existing messages
    chatArea.innerHTML = '';

    try {
        const response = await fetch(`fetch_messages.php?group_id=${friend.group_id}`);
        const messages = await response.json();

        if (!Array.isArray(messages)) {
            throw new Error("Invalid response format");
        }

        // Decrypt each message before displaying
        for (const msg of messages) {
            const decryptedMessage = await decryptMessage(msg.message);
            const sender = msg.sender_id !== friend.user_id ? 'me' : msg.username;
            appendMessageToChat(decryptedMessage, sender);
        }
    } catch (error) {
        console.error("Failed to fetch messages:", error);
        alert("Could not load messages. Please try again.");
    }
}

//sends the typed message to the selected user
async function sendMessage() {
    const messageInput = document.getElementById('messageInput');
    let rawMessage = messageInput.value.trim();

    const MAX = 190; // Restrict message length
    //validation
    if (!rawMessage) {
        alert("Please enter a message.");
        return;
    }

    if (rawMessage.length > MAX) {
        alert(`Message is too long. Max allowed size is ${MAX} characters.`);
        return;
    }

    if (!currentChatGroupId) {
        alert("No chat is currently active.");
        return;
    }
    //encrypt message
    const encryptedMessage = await encryptMessage(rawMessage);
    console.log("Encrypted message:", encryptedMessage);
    //store message in database
    try {
        const response = await fetch('send_message.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `group_id=${encodeURIComponent(currentChatGroupId)}&message=${encodeURIComponent(encryptedMessage)}`,
        });

        const data = await response.json();
        if (data.success) {
            appendMessageToChat(rawMessage, 'me');
            messageInput.value = ''; // Clear input field after sending
        } else {
            console.error('Error sending message:', data.error);
            alert(data.error);
        }
    } catch (error) {
        console.error("Request failed:", error);
        alert("Failed to send message. Please try again.");
    }
}

//adds messages to the chat window
function appendMessageToChat(message, sender) {
    const chatArea = document.getElementById('chatArea');
    const messageElement = document.createElement('div');
    //send sender tags
    messageElement.className = sender === 'me' ? 'chat-message sent' : 'chat-message received';
    messageElement.innerHTML = sender === 'me'
        ? `<strong>You:</strong> ${message}`
        : `<strong>${sender}:</strong> ${message}`;
    //append it to the window
    chatArea.appendChild(messageElement);
    chatArea.scrollTop = chatArea.scrollHeight;  // Auto-scroll to the latest message
}

//when clicked will run Signup Function
document.addEventListener("DOMContentLoaded", function () {
    document.getElementById("signup_submit").addEventListener("click", function (event) {
        event.preventDefault();
        signup();
    });
});
// creates an accound for a new user
async function signup() {
    console.log("Signup function triggered");

    // Get input values
    const username = document.getElementById("username").value.trim();
    const password = document.getElementById("password").value;
    const check_password = document.getElementById("check_password").value;
    const firstname = document.getElementById("firstname").value.trim();
    const lastname = document.getElementById("lastname").value.trim();
    const email = document.getElementById("email").value.trim();
    console.log("Inputs:", { username, password, check_password, firstname, lastname, email });

    //  Validation Checks
    try {
        // Check if fields are empty
        if (!username || !password || !check_password || !firstname || !lastname || !email) {
            throw new Error("All fields must be filled out.");
        }

        // Check if passwords match
        if (password !== check_password) {
            throw new Error("Passwords do not match.");
        }

        // Generate Key set and retrive public key
        const publicKey = await keygen(username);
        console.log("Public Key received in signup:", publicKey);

        // Send data to server
        const response = await fetch("signup.php", {
            method: "POST",
            headers: {
                "Content-Type": "application/x-www-form-urlencoded",
            },
            body: new URLSearchParams({
                username: username,
                password: password,
                check_password: check_password,
                firstname: firstname,
                lastname: lastname,
                email: email,
                public_key: publicKey
            })
        });

        const result = await response.json();

        console.log("Signup Response:", result);

        //  Check if server returned an actual error
        if (result.status !== "success") {
            throw new Error(result.message || "Signup failed.");
        }

        //  Signup successful, redirect
        alert("Signup successful!");
        window.location.href = "index.html";

    } catch (error) {
        console.error("Error during signup:", error.message);
        alert(`Signup Error: ${error.message}`);
    }
}

//generates the RSA key pair
async function keygen(username) {
    // Generate an RSA key pair (public/private)
    const rsaGenAlgorithm = {
        name: "RSA-OAEP",
        modulusLength: 2048,
        publicExponent: new Uint8Array([1, 0, 1]),
        hash: "SHA-256"
    };

    const keyUsages = ["encrypt", "decrypt"];

    try {
        const keyPair = await crypto.subtle.generateKey(rsaGenAlgorithm, true, keyUsages);

        // Export the public key
        const exportedPublicKey = await crypto.subtle.exportKey("spki", keyPair.publicKey);
        const publicKeyBase64 = btoa(String.fromCharCode(...new Uint8Array(exportedPublicKey)));
        // Store private key securely in IndexedDB
        await storePrivateKey(username,keyPair.privateKey);
        return publicKeyBase64;
    } catch (err) {
        console.error("Error generating RSA key:", err);
    }
}

//stores the private key in index DB
async function storePrivateKey(user_id, privateKey) {
    try {
        if (!user_id) {
            throw new Error("User ID is required to store a private key.");
        }

        // Export the private key in PKCS8 format (binary)
        const exportedKey = await crypto.subtle.exportKey("pkcs8", privateKey);
        const base64Key = btoa(String.fromCharCode(...new Uint8Array(exportedKey)));

        const dbRequest = indexedDB.open("YapChatKeys", 2); // Use version 2 or higher

        dbRequest.onupgradeneeded = (event) => {
            const db = event.target.result;
            if (!db.objectStoreNames.contains("keys")) {
                db.createObjectStore("keys", { keyPath: "user_id" });
                console.log("Created object store 'keys'.");
            }
        };

        dbRequest.onsuccess = (event) => {
            const db = event.target.result;

            if (!db.objectStoreNames.contains("keys")) {
                console.error("Object store 'keys' does not exist after upgrade.");
                return;
            }

            const transaction = db.transaction("keys", "readwrite");
            const store = transaction.objectStore("keys");

            store.put({ user_id: user_id, key: base64Key });

            console.log(`Private key stored securely for user_id: ${user_id}`);
        };

        dbRequest.onerror = (event) => {
            console.error("Error opening IndexedDB:", event.target.error);
        };

    } catch (error) {
        console.error("Error exporting private key:", error);
    }
}

// fetches the private key from index DB
async function getPrivateKey(user_id) {
    return new Promise((resolve, reject) => {
        if (!user_id) {
            reject("User ID is required to retrieve the private key.");
            return;
        }

        const dbRequest = indexedDB.open("YapChatKeys", 2); // Ensure correct version

        dbRequest.onupgradeneeded = (event) => {
            const db = event.target.result;
            if (!db.objectStoreNames.contains("keys")) {
                db.createObjectStore("keys", { keyPath: "user_id" });
                console.log("Created object store 'keys' in getPrivateKey.");
            }
        };

        dbRequest.onsuccess = (event) => {
            const db = event.target.result;

            if (!db.objectStoreNames.contains("keys")) {
                console.error("Object store 'keys' does not exist.");
                reject("Object store 'keys' not found.");
                return;
            }

            const transaction = db.transaction("keys", "readonly");
            const store = transaction.objectStore("keys");
            const request = store.get(user_id);

            request.onsuccess = async () => {
                if (!request.result) {
                    console.error(`No private key found for user_id: ${user_id}`);
                    resolve(null);
                    return;
                }

                const base64Key = request.result.key;
                const binaryKey = Uint8Array.from(atob(base64Key), c => c.charCodeAt(0));

                try {
                    const privateKey = await crypto.subtle.importKey(
                        "pkcs8",
                        binaryKey.buffer,
                        { name: "RSA-OAEP", hash: "SHA-1" },
                        true,
                        ["decrypt"]
                    );

                    console.log(`Private key retrieved for user_id: ${user_id}`);
                    resolve(privateKey);
                } catch (error) {
                    console.error("Error importing private key:", error);
                    resolve(null);
                }
            };

            request.onerror = () => {
                reject("Error retrieving private key from IndexedDB.");
            };
        };

        dbRequest.onerror = () => {
            reject("Error opening IndexedDB.");
        };
    });
}


//fetches the databases public key
async function fetchPublicKey() {
    try {
        //fetch the public key from the server
        const response = await fetch('publickey.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
        });

        // Check response
        if (!response.ok) {
            console.error("Failed to fetch public key: " + response.statusText);
            return null;
        }

        const result = await response.json();
        if (result.success && result.public_key) {
            // Remove PEM headers footers and line breaks to extract the Base64 string
            let pemKey = result.public_key.replace(/-----BEGIN PUBLIC KEY-----|-----END PUBLIC KEY-----|\n/g, '').trim();

            // Convert the Base64 string into a binary string
            const binaryDerString = window.atob(pemKey);
            // Create a Uint8Array from the binary string
            const binaryDer = new Uint8Array(binaryDerString.length);
            for (let i = 0; i < binaryDerString.length; i++) {
                binaryDer[i] = binaryDerString.charCodeAt(i);
            }

            // Import the public key with RSA-OAEP
            const publicKey = await crypto.subtle.importKey(
                "spki",
                binaryDer.buffer,
                {
                    name: "RSA-OAEP",
                    hash: { name: "SHA-1" }
                },
                false,
                ["encrypt"]
            );

            return publicKey;
        } else {
            console.error("Failed to fetch public key or key format is invalid.");
            return null;
        }
    } catch (error) {
        // Catch any errors and log them for debugging purposes
        console.error("Error fetching public key:", error);
        return null;
    }
}


// encrypts users messages
async function encryptMessage(message) {
    try {
        // Fetch the receiver's public key
        const publickey = await fetchPublicKey();
        if (publickey) {
            // encrypt message
            const encodedMessage = new TextEncoder().encode(message);

            // Encrypt the message using RSA-OAEP with SHA-1 as the hash function
            const encryptedMessage = await crypto.subtle.encrypt(
                {
                    name: "RSA-OAEP",
                    hash: { name: "SHA-1" } // Changed from "SHA-256" to "SHA-1"
                },
                publickey,
                encodedMessage
            );

            // Convert the ArrayBuffer to a Base64-encoded string
            const encryptedMessageBase64 = btoa(String.fromCharCode(...new Uint8Array(encryptedMessage)));
            return encryptedMessageBase64;
        } else {
            console.error("Unable to encrypt message, public key not found.");
            return null;
        }
    } catch (error) {
        console.error("Error encrypting message:", error);
        return null;
    }
}

//decrypts a message to the user
async function decryptMessage(encryptedMessageBase64) {
    try {
        // Fetch private key
        const response = await fetch("username.php", {
            method: "POST",
            headers: { "Content-Type": "application/x-www-form-urlencoded" },
        });

        const data = await response.json();
        if (!data.username) {
            console.error("Invalid response: Missing username.");
            return "[Decryption Failed]";
        }

        const privateKey = await getPrivateKey(data.username);
        if (!privateKey) {
            console.error("Private key not found.");
            return "[Decryption Failed]";
        }

        console.log("Using private key for user:", data.username);
        console.log("Base64 Encrypted Message:", encryptedMessageBase64);

        // Fix Base64 decoding issue
        const binaryString = atob(encryptedMessageBase64.trim());
        const encryptedMessage = new Uint8Array(binaryString.length);
        for (let i = 0; i < binaryString.length; i++) {
            encryptedMessage[i] = binaryString.charCodeAt(i);
        }

        console.log("Uint8Array Before Decryption:", encryptedMessage);

        // Decrypt
        const decryptedBuffer = await crypto.subtle.decrypt(
            { name: "RSA-OAEP", hash: { name: "SHA-1" } },
            privateKey,
            encryptedMessage
        );

        return new TextDecoder().decode(decryptedBuffer);
    } catch (error) {
        console.error("Error decrypting message:", error);
        return "[Decryption Failed]";
    }
}