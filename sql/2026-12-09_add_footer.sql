-- Per-draw footer text shown in emails and on the participant page.
-- Run once, BEFORE uploading the new code (the code reads this column).
ALTER TABLE secret_santa_sorteos
  ADD COLUMN footer TEXT NULL AFTER noPartners;
