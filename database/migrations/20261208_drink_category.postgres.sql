INSERT INTO public.categories (name) VALUES ('Drink')
ON CONFLICT (name) DO NOTHING;
