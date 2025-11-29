import os

# Получаем текущую директорию
current_dir = os.getcwd()

# Получаем список всех файлов в текущей директории
files = os.listdir(current_dir)

# Имя текущего скрипта (чтобы исключить его из записи)
current_script = os.path.basename(__file__)

# Открываем файл для записи
with open('1.txt', 'w', encoding='utf-8') as output_file:
    for file in files:
        # Проверяем, что это файл (а не директория) и исключаем текущий скрипт
        if os.path.isfile(file) and file != current_script and file != '1.txt':
            # Получаем полный путь к файлу
            full_path = os.path.join(current_dir, file)
            
            # Записываем название файла
            output_file.write(full_path + '\n')
            
            # Читаем и записываем содержимое файла
            try:
                with open(file, 'r', encoding='utf-8') as input_file:
                    content = input_file.read()
                    output_file.write(content + '\n')
            except UnicodeDecodeError:
                # Если файл не текстовый, пропускаем его содержимое
                output_file.write('[Бинарный файл - содержимое не может быть прочитано]\n')
            except Exception as e:
                output_file.write(f'[Ошибка чтения файла: {str(e)}]\n')
            
            # Разделитель между файлами
            output_file.write('\n' + '='*50 + '\n\n')

print("Список файлов и их содержимое успешно записаны в 1.txt")
