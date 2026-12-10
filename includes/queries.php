<?php
declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| HOTEL QUERIES
|--------------------------------------------------------------------------
*/

function getAllHotels(PDO $pdo): array
{
    $stmt = $pdo->query(
        "SELECT hotel_id, name, location, rating
         FROM hotels
         ORDER BY name ASC"
    );

    return $stmt->fetchAll();
}


/*
|--------------------------------------------------------------------------
| USER QUERIES
|--------------------------------------------------------------------------
*/

function getUserByEmail(PDO $pdo, string $email): array|false
{
    $stmt = $pdo->prepare(
        "SELECT user_id, username, email, password_hash, role
         FROM users
         WHERE email = :email
         LIMIT 1"
    );

    $stmt->execute(['email' => $email]);

    return $stmt->fetch();
}


/*
|--------------------------------------------------------------------------
| MANAGER QUERIES
|--------------------------------------------------------------------------
*/

function createManagerAccount(
    PDO $pdo,
    string $username,
    string $email,
    string $password
): bool {
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $pdo->prepare(
        "INSERT INTO users
         (username, email, password_hash, role)
         VALUES
         (:username, :email, :password_hash, :role)"
    );

    return $stmt->execute([
        'username' => $username,
        'email' => $email,
        'password_hash' => $passwordHash,
        'role' => 'manager'
    ]);
}


/*
|--------------------------------------------------------------------------
| GUEST FEEDBACK QUERIES
|--------------------------------------------------------------------------
*/

function saveGuestFeedback(
    PDO $pdo,
    int $hotelId,
    string $fullName,
    string $email,
    string $phone,
    int $rating,
    string $comment
): void {

    try {
        $pdo->beginTransaction();

        // Check whether the guest already exists
        $stmt = $pdo->prepare(
            "SELECT guest_id
             FROM guests
             WHERE email = :email
             LIMIT 1"
        );

        $stmt->execute(['email' => $email]);

        $guest = $stmt->fetch();

        if ($guest) {
            $guestId = (int) $guest['guest_id'];

            // Update existing guest details
            $stmt = $pdo->prepare(
                "UPDATE guests
                 SET full_name = :full_name,
                     phone = :phone
                 WHERE guest_id = :guest_id"
            );

            $stmt->execute([
                'full_name' => $fullName,
                'phone' => $phone !== '' ? $phone : null,
                'guest_id' => $guestId
            ]);

        } else {

            // Register a new guest
            $stmt = $pdo->prepare(
                "INSERT INTO guests
                 (full_name, email, phone)
                 VALUES
                 (:full_name, :email, :phone)"
            );

            $stmt->execute([
                'full_name' => $fullName,
                'email' => $email,
                'phone' => $phone !== '' ? $phone : null
            ]);

            $guestId = (int) $pdo->lastInsertId();
        }

        // Save guest feedback
        $stmt = $pdo->prepare(
            "INSERT INTO feedbacks
             (hotel_id, guest_id, rating, comment)
             VALUES
             (:hotel_id, :guest_id, :rating, :comment)"
        );

        $stmt->execute([
            'hotel_id' => $hotelId,
            'guest_id' => $guestId,
            'rating' => $rating,
            'comment' => $comment
        ]);

        // Calculate and update the hotel's average rating
        $stmt = $pdo->prepare(
        "UPDATE hotels
           SET rating = (
            SELECT COALESCE(AVG(f.rating), 0)
            FROM feedbacks f
            WHERE f.hotel_id = hotels.hotel_id
            )
           WHERE hotel_id = :hotel_id"
);

$stmt->execute([
    'hotel_id' => $hotelId
]);

        $pdo->commit();

    } catch (Throwable $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $e;
    }
}


/*
|--------------------------------------------------------------------------
| GET ALL FEEDBACK
|--------------------------------------------------------------------------
*/

function getAllFeedback(PDO $pdo): array
{
    $stmt = $pdo->query(
        "SELECT
            f.feedback_id,
            f.hotel_id,
            f.rating,
            f.comment,
            f.created_at,
            f.response,
            g.full_name,
            g.email,
            g.phone,
            h.name AS hotel_name,
            h.location AS hotel_location
         FROM feedbacks f
         INNER JOIN guests g
            ON f.guest_id = g.guest_id
         INNER JOIN hotels h
            ON f.hotel_id = h.hotel_id
         ORDER BY f.created_at DESC"
    );

    return $stmt->fetchAll();
}


/*
|--------------------------------------------------------------------------
| SAVE OR UPDATE MANAGER RESPONSE
|--------------------------------------------------------------------------
*/

function saveFeedbackResponse(
    PDO $pdo,
    int $feedbackId,
    string $response
): bool {

    $stmt = $pdo->prepare(
        "UPDATE feedbacks
         SET response = :response
         WHERE feedback_id = :feedback_id"
    );

    return $stmt->execute([
        'response' => $response,
        'feedback_id' => $feedbackId
    ]);
}


/*
|--------------------------------------------------------------------------
| GUEST MANAGEMENT QUERIES
|--------------------------------------------------------------------------
*/

function getGuestsWithFeedback(PDO $pdo): array
{
    $stmt = $pdo->query(
        "SELECT
            g.guest_id,
            g.full_name,
            g.email,
            g.phone,
            COUNT(f.feedback_id) AS feedback_count,
            MAX(f.created_at) AS last_feedback_date
         FROM guests g
         INNER JOIN feedbacks f
            ON g.guest_id = f.guest_id
         GROUP BY
            g.guest_id,
            g.full_name,
            g.email,
            g.phone
         ORDER BY last_feedback_date DESC"
    );

    return $stmt->fetchAll();
}


/*
|--------------------------------------------------------------------------
| HOTEL DETAILS QUERIES
|--------------------------------------------------------------------------
*/

function getHotelById(PDO $pdo, int $hotelId): array|false
{
    $stmt = $pdo->prepare(
        "SELECT hotel_id, name, location, rating
         FROM hotels
         WHERE hotel_id = :hotel_id
         LIMIT 1"
    );

    $stmt->execute(['hotel_id' => $hotelId]);

    return $stmt->fetch();
}


function getFeedbackByHotel(PDO $pdo, int $hotelId): array
{
    $stmt = $pdo->prepare(
        "SELECT
            f.feedback_id,
            f.rating,
            f.comment,
            f.created_at,
            f.response,
            g.full_name
         FROM feedbacks f
         INNER JOIN guests g
            ON f.guest_id = g.guest_id
         WHERE f.hotel_id = :hotel_id
         ORDER BY f.created_at DESC"
    );

    $stmt->execute(['hotel_id' => $hotelId]);

    return $stmt->fetchAll();
}
