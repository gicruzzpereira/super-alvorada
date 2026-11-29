UPDATE cupons
SET limite_usos = usos + 1,
    descricao = 'Frete grátis em entregas agendadas ou expressas. Oferta com disponibilidade limitada.'
WHERE codigo = 'FRETEGRATIS50' AND tipo = 'frete_gratis' AND limite_usos = 50;
