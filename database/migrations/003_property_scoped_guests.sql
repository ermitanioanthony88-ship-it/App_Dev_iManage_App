USE hotel_room_manager;

ALTER TABLE guests
    ADD COLUMN property_id BIGINT UNSIGNED NULL AFTER guest_id;

CREATE TEMPORARY TABLE guest_property_map (
    old_guest_id BIGINT UNSIGNED NOT NULL,
    property_id BIGINT UNSIGNED NOT NULL,
    new_guest_id BIGINT UNSIGNED DEFAULT NULL,
    PRIMARY KEY (old_guest_id, property_id)
);

INSERT IGNORE INTO guest_property_map (old_guest_id, property_id)
SELECT guest_id, property_id
FROM (
    SELECT r.guest_id, r.property_id
    FROM reservations r
    UNION
    SELECT rg.guest_id, r.property_id
    FROM reservation_guests rg
    JOIN reservations r ON r.reservation_id=rg.reservation_id
) AS linked_guests;

UPDATE guests g
JOIN (
    SELECT old_guest_id, MIN(property_id) AS property_id
    FROM guest_property_map
    GROUP BY old_guest_id
) AS first_property ON first_property.old_guest_id=g.guest_id
SET g.property_id=first_property.property_id;

UPDATE guest_property_map m
JOIN guests g ON g.guest_id=m.old_guest_id AND g.property_id=m.property_id
SET m.new_guest_id=m.old_guest_id;

DELIMITER //
CREATE PROCEDURE copy_shared_property_guests()
BEGIN
    DECLARE finished INT DEFAULT 0;
    DECLARE source_guest_id BIGINT UNSIGNED;
    DECLARE target_property_id BIGINT UNSIGNED;
    DECLARE copied_guest_id BIGINT UNSIGNED;
    DECLARE guest_cursor CURSOR FOR
        SELECT m.old_guest_id,m.property_id
        FROM guest_property_map m
        WHERE m.property_id > (
            SELECT MIN(first_property.property_id)
            FROM guest_property_map AS first_property
            WHERE first_property.old_guest_id=m.old_guest_id
        );
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET finished=1;

    OPEN guest_cursor;
    copy_loop: LOOP
        FETCH guest_cursor INTO source_guest_id,target_property_id;
        IF finished=1 THEN
            LEAVE copy_loop;
        END IF;

        INSERT INTO guests(
            property_id,first_name,middle_name,last_name,email,phone,address,
            identification_type,identification_number,date_of_birth,
            emergency_contact_name,emergency_contact_phone,notes
        )
        SELECT
            target_property_id,first_name,middle_name,last_name,email,phone,address,
            identification_type,identification_number,date_of_birth,
            emergency_contact_name,emergency_contact_phone,notes
        FROM guests
        WHERE guest_id=source_guest_id;

        SET copied_guest_id=LAST_INSERT_ID();
        UPDATE guest_property_map
        SET new_guest_id=copied_guest_id
        WHERE old_guest_id=source_guest_id AND property_id=target_property_id;
    END LOOP;
    CLOSE guest_cursor;
END//
DELIMITER ;

CALL copy_shared_property_guests();
DROP PROCEDURE copy_shared_property_guests;

UPDATE reservations r
JOIN guest_property_map m ON m.old_guest_id=r.guest_id AND m.property_id=r.property_id
SET r.guest_id=m.new_guest_id;

UPDATE reservation_guests rg
JOIN reservations r ON r.reservation_id=rg.reservation_id
JOIN guest_property_map m ON m.old_guest_id=rg.guest_id AND m.property_id=r.property_id
SET rg.guest_id=m.new_guest_id;

UPDATE stays s
JOIN reservations r ON r.reservation_id=s.reservation_id
JOIN guest_property_map m ON m.old_guest_id=s.guest_id AND m.property_id=r.property_id
SET s.guest_id=m.new_guest_id;

SET @property_count = (SELECT COUNT(*) FROM properties);
SET @only_property_id = (SELECT MIN(property_id) FROM properties);
UPDATE guests
SET property_id=@only_property_id
WHERE property_id IS NULL AND @property_count=1;

ALTER TABLE guests
    ADD KEY idx_guest_property (property_id),
    ADD CONSTRAINT guests_ibfk_1
        FOREIGN KEY (property_id) REFERENCES properties(property_id)
        ON DELETE CASCADE;

DROP TEMPORARY TABLE guest_property_map;
