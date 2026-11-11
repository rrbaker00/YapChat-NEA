<!DOCTYPE html>
<html>
    <head>
        <script src="scripts.js"></script>
        <link rel="icon" type="image/png" sizes="32x32" href="Better web logo.png">
        <link rel="stylesheet" href="style.css">
        <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
        <title>YAPchat - Add Friends</title>
    </head>
    <body id="main_page">
        <div id="add_friend" class="wrapper">
            <form action="friend_request.php" method="post">
                <h1>Add Friends</h1>
                <div class="input_box" id="friend-input">
                    <label for="new_friend"></label><input type="text" id="new_friend" name="new_friend" placeholder="Friend's username" required>
                </div>
                <div class="submit_div">
                    <button class="btn" type="submit">Add</button>
                </div>
            </form>
            <br>
            <a href="main.html"><button class="btn">Back</button></a>
        </div>
        <div id="friend-requests" class="wrapper">
            <h2>Pending Friend Requests</h2>
            <?php
            require_once 'db_config.php';
            session_start();

            // Establish database connection
            $conn = mysqli_connect(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

            // Check connection
            if (!$conn) {
                die("Connection failed: " . mysqli_connect_error());
            }

            $friend_id = $_SESSION['user_id'];

            // Secure the friend ID using mysqli_real_escape_string
            $friend_id = mysqli_real_escape_string($conn, $friend_id);

            // SQL query to fetch pending friend requests
            $sql = "
                SELECT fr.request_id, fr.user_id, ui.username AS sender_username, fr.friend_id, fr.accepted
                FROM friend_requests fr
                JOIN user_info ui ON fr.user_id = ui.user_id
                WHERE fr.friend_id = '$friend_id' AND fr.accepted = 0
            ";

            // Execute the query
            $result = mysqli_query($conn, $sql);

            // Generate the table dynamically
            if ($result && mysqli_num_rows($result) > 0) {
                echo "<table class = 'table'>
                        <tr>
                            <th>Request ID</th>
                            <th>Sender Username</th>
                            <th>Action</th>
                        </tr>";
                while ($row = mysqli_fetch_assoc($result)) {
                    echo "<tr>
                            <td>{$row['request_id']}</td>
                            <td>{$row['sender_username']}</td>
                            <td><button onclick=\"accept_friend({$row['request_id']})\">Accept</button></td>
                            <td><button onclick=\"removeFriend({$row['request_id']},1)\">Reject</button></td>
                        </tr>";
                        }
                        
                echo "</table>";
            } else {
                echo "<p>No friend requests found.</p>";
            }

            // Close the connection
            mysqli_close($conn);
            ?>
        </div>
        <script src="scripts.js"></script>
    </body>
</html>