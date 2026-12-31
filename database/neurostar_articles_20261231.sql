-- Import into the site's existing database after exporting a full backup.
-- Only the eight matching posts are edited. Keep their first pre-edit copies.
SET NAMES utf8mb4 COLLATE utf8mb4_general_ci;
SET @ready = 0;
CREATE TABLE IF NOT EXISTS blogs_before_20261231 LIKE blogs;
CREATE TABLE IF NOT EXISTS services_before_20261231 LIKE services;

CREATE TEMPORARY TABLE ns_references (
    slug VARCHAR(255) PRIMARY KEY,
    new_service VARCHAR(50),
    related VARCHAR(255) NOT NULL,
    nhs VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

SET @heart = '<a href="https://neurostarhospital.com/cardiology.php" style="color:#0d6efd">Cardiology and heart care</a>';
SET @brain = '<a href="https://neurostarhospital.com/neurology.php" style="color:#0d6efd">Neurology and stroke care</a>';
SET @vascular = '<a href="https://neurostarhospital.com/Vascular-surgery.php" style="color:#0d6efd">Vascular surgery</a>';
SET @veins = '<a href="https://neurostarhospital.com/Vascular-surgery.php" style="color:#0d6efd">Varicose veins care</a>';
SET @nhs_pad = '<a href="https://www.nhs.uk/conditions/peripheral-arterial-disease-pad/" style="color:#0d6efd">Peripheral arterial disease, NHS</a>';
SET @nhs_veins = '<a href="https://www.nhs.uk/conditions/varicose-veins/" style="color:#0d6efd">Varicose veins, NHS</a>';

INSERT INTO ns_references (slug, new_service, related, nhs) VALUES
    ('living-with-pacemaker-precautions', NULL, @heart,
     '<a href="https://www.nhs.uk/tests-and-treatments/pacemaker-implantation/" style="color:#0d6efd">Pacemakers, NHS</a>'),
    ('stroke-warning-signs-and-emergency-care', 'Neurology', @brain,
     '<a href="https://www.nhs.uk/conditions/stroke/" style="color:#0d6efd">Stroke, NHS</a>'),
    ('paralysis-causes-symptoms-treatment', 'Neurology', @brain,
     '<a href="https://www.nhs.uk/symptoms/paralysis/" style="color:#0d6efd">Paralysis, NHS</a>'),
    ('peripheral-artery-disease-leg-pain', 'Vascular Care', @vascular, @nhs_pad),
    ('diabetic-foot-wounds-warning-signs', 'Vascular Care', @vascular, @nhs_pad),
    ('obesity-varicose-veins-causes-treatment', NULL, @veins, @nhs_veins),
    ('leg-heaviness-swelling-varicose-veins', NULL, @veins, @nhs_veins),
    ('heart-attack-symptoms-beyond-left-chest-pain', NULL, @heart,
     '<a href="https://www.nhs.uk/conditions/heart-attack/" style="color:#0d6efd">Heart attack, NHS</a>');

-- Stage all text in one collation, independent of the host database's defaults.
CREATE TEMPORARY TABLE ns_edits (
    id INT PRIMARY KEY,
    slug VARCHAR(255) NOT NULL,
    full_content LONGTEXT,
    telugu_title VARCHAR(255),
    telugu_full_content LONGTEXT,
    service VARCHAR(255),
    links TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

START TRANSACTION;
INSERT INTO ns_edits (id, slug, full_content, telugu_title, telugu_full_content, service, links)
SELECT b.id, b.slug, b.full_content, b.telugu_title, b.telugu_full_content,
       COALESCE(r.new_service, b.service) AS service,
       CONCAT('<p style="color:#000">Read more: ', r.related,
              '</p><p style="color:#000">Source: ', r.nhs, '</p>') AS links
FROM blogs b JOIN ns_references r ON BINARY b.slug = BINARY r.slug
FOR UPDATE;

-- Match complete Quill paragraphs so a revised paragraph cannot be cut in half.
SET @old_pacemaker = CONCAT(
    '<p><span style="background-color: transparent; color: rgb(0, 0, 0);">Living with a pacemaker requires ongoing attention to device function and overall heart health. </span>',
    '<strong style="background-color: transparent; color: rgb(0, 0, 0);">Neurostar Multispeciality Hospital, Kakinada</strong>',
    '<span style="background-color: transparent; color: rgb(0, 0, 0);">, provides a setting for patients to seek medical guidance regarding heart-related symptoms and cardiovascular health.</span></p>',
    '<p><strong style="background-color: transparent; color: rgb(0, 0, 0);">Dr. V. Guru Kiran Dangeti, Cardiologist (MBBS, MD – General Medicine, DM – Cardiology),</strong>',
    '<span style="background-color: transparent; color: rgb(0, 0, 0);"> is a suitable specialist to acknowledge in an educational article about heart rhythm conditions and cardiovascular care, subject to confirmation of his current role at the hospital.</span></p>'
);
SET @new_pacemaker = '<p style="color:#000">A pacemaker needs regular checks even when you feel well. Dr. V. Guru Kiran Dengeti, MD (General Medicine), DM (Cardiology), is the cardiologist at Neurostar Multi Speciality Hospital, Kakinada. Call 91214 76777 to ask about his OP timings, and bring your pacemaker card and old reports.</p>';
UPDATE ns_edits
SET full_content = REPLACE(full_content, @old_pacemaker, @new_pacemaker),
    telugu_full_content = REPLACE(telugu_full_content, 'Dr. V. Guru Kiran Dangeti, Cardiologist', 'Dr. V. Guru Kiran Dengeti, Cardiologist')
WHERE slug = 'living-with-pacemaker-precautions';

SET @old_stroke_en = CONCAT(
    '<p><span style="background-color: transparent; color: rgb(0, 0, 0);">If you are searching for </span>',
    '<strong style="background-color: transparent; color: rgb(0, 0, 0);"><a href="https://neurostarhospital.com/neuro-surgery.php" rel="noopener noreferrer" target="_blank">stroke treatment in Kakinada</a>, stroke emergency care in Kakinada, or a neurosurgeon in Kakinada</strong>',
    '<span style="background-color: transparent; color: rgb(0, 0, 0);">, timely evaluation at a specialized hospital can be an important step when warning signs appear.</span></p>'
);
SET @old_stroke_te = CONCAT(
    '<p><span style="background-color: transparent; color: rgb(0, 0, 0);">మీరు </span>',
    '<strong style="background-color: transparent; color: rgb(0, 0, 0);">కాకినాడలో స్ట్రోక్ చికిత్స, కాకినాడలో స్ట్రోక్ ఎమర్జెన్సీ కేర్ లేదా కాకినాడలో న్యూరోసర్జన్</strong>',
    '<span style="background-color: transparent; color: rgb(0, 0, 0);"> కోసం వెతుకుతున్నట్లయితే, స్ట్రోక్ లక్షణాలు కనిపించినప్పుడు ఆలస్యం చేయకుండా ప్రత్యేక వైద్య కేంద్రంలో అత్యవసరంగా పరీక్షలు చేయించుకోవడం ఎంతో ముఖ్యం.</span></p>'
);
SET @new_stroke_en = '<p style="color:#000">If anyone near you in Kakinada shows these signs, bring them to the Neurostar emergency department at any hour. Call 91214 76777 on the way so that the team is ready.</p>';
SET @new_stroke_te = '<p style="color:#000">కాకినాడలో ఎవరికైనా ఈ లక్షణాలు కనిపిస్తే, ఏ సమయంలోనైనా వెంటనే న్యూరోస్టార్ హాస్పిటల్ ఎమర్జెన్సీకి తీసుకురండి. వచ్చే దారిలో 91214 76777 కు ఫోన్ చేయండి.</p>';
UPDATE ns_edits
SET telugu_title = REPLACE(telugu_title, 'మెదడుస్ట్రోక్', 'మెదడు స్ట్రోక్'),
    full_content = REPLACE(full_content, @old_stroke_en, @new_stroke_en),
    telugu_full_content = REPLACE(telugu_full_content, @old_stroke_te, @new_stroke_te)
WHERE slug = 'stroke-warning-signs-and-emergency-care';

SET @hospital = 'Neurostar Multi Speciality Hospital';
UPDATE ns_edits
SET full_content = REPLACE(REPLACE(full_content, 'Neurostar Multispeciality Hospital', @hospital), 'Neurostar Multispecialty Hospital', @hospital),
    telugu_full_content = REPLACE(REPLACE(telugu_full_content, 'Neurostar Multispeciality Hospital', @hospital), 'Neurostar Multispecialty Hospital', @hospital);

SET @disclaimer = '<p><em>Medical disclaimer:';
UPDATE ns_edits
SET full_content = CASE WHEN slug = 'living-with-pacemaker-precautions'
    THEN REPLACE(full_content, @disclaimer, CONCAT(links, @disclaimer))
    ELSE CONCAT(full_content, links) END
WHERE full_content NOT LIKE '%Read more:%' AND full_content NOT LIKE '%Source:%';

-- Do not apply a partial batch if an article is missing, duplicated or has different markup.
SELECT COUNT(*) = 8 AND COUNT(DISTINCT slug) = 8 AND COUNT(CASE WHEN
    LOCATE(links, full_content) > 0
    AND CONCAT(full_content, telugu_full_content) NOT LIKE '%Multispec%'
    AND CASE slug
        WHEN 'living-with-pacemaker-precautions' THEN
            LOCATE(@new_pacemaker, full_content) > 0
            AND LOCATE('Patients with a pacemaker should consult', full_content) > 0
            AND LOCATE(CONCAT(links, @disclaimer), full_content) > 0
            AND LOCATE('Dr. V. Guru Kiran Dengeti, Cardiologist', telugu_full_content) > 0
            AND CONCAT(full_content, telugu_full_content) NOT REGEXP 'subject to|Dangeti'
        WHEN 'stroke-warning-signs-and-emergency-care' THEN
            LOCATE('మెదడు స్ట్రోక్', telugu_title) > 0
            AND LOCATE(@new_stroke_en, full_content) > 0
            AND LOCATE(@new_stroke_te, telugu_full_content) > 0
        ELSE TRUE END
    THEN 1 END) = 8 INTO @ready
FROM ns_edits;

-- Save the category list before adding anything, once per installation.
INSERT INTO services_before_20261231
SELECT s.* FROM services s
WHERE @ready AND NOT EXISTS (SELECT 1 FROM blogs_before_20261231);

INSERT INTO blogs_before_20261231
SELECT b.* FROM blogs b JOIN ns_edits e ON e.id = b.id
LEFT JOIN blogs_before_20261231 old ON old.id = b.id
WHERE @ready AND old.id IS NULL;

SET @ready = @ready AND (
    SELECT COUNT(*) = 8 FROM ns_edits e JOIN blogs_before_20261231 b
    ON b.id = e.id AND BINARY b.slug = BINARY e.slug
);

-- The admin dropdown uses services.service_name and allocates service_id sequentially.
INSERT INTO services (service_id, service_name)
SELECT COALESCE(MAX(service_id), 0) + 1, 'Neurology' FROM services
HAVING @ready AND COUNT(CASE WHEN service_name = 'Neurology' THEN 1 END) = 0;
INSERT INTO services (service_id, service_name)
SELECT COALESCE(MAX(service_id), 0) + 1, 'Vascular Care' FROM services
HAVING @ready AND COUNT(CASE WHEN service_name = 'Vascular Care' THEN 1 END) = 0;

UPDATE blogs b JOIN ns_edits e ON e.id = b.id
SET b.service = e.service, b.telugu_title = e.telugu_title,
    b.full_content = e.full_content, b.telugu_full_content = e.telugu_full_content
WHERE @ready;
SET @changed = ROW_COUNT();
-- The upload-only installer validates the staged changes here before committing.
COMMIT;

DROP TEMPORARY TABLE ns_edits, ns_references;
SELECT IF(@ready, 'Verified all 8 articles', 'Skipped batch. Check article slugs, editor markup and backup.') AS result,
       @changed AS articles_changed;
