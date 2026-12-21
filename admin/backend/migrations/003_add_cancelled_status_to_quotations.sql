ALTER TABLE quotations
MODIFY status ENUM(
    'draft',
    'sent',
    'accepted',
    'rejected',
    'converted',
    'cancelled'
) NOT NULL DEFAULT 'draft';