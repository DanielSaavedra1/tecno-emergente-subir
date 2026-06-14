import { useCallback, useMemo, useRef } from 'react';
import { highlightPython } from './syntax-highlighter';

/**
 * Props para el componente CodeEditor
 */
type CodeEditorProps = {
    value: string;
    onChange: (code: string) => void;
    fileName?: string;
    placeholder?: string;
};

/**
 * Mapeo de apertura -> cierre para auto-pairs
 */
const AUTO_PAIRS: Record<string, string> = {
    '(': ')',
    '[': ']',
    '{': '}',
    '"': '"',
    "'": "'",
    '`': '`',
};

/**
 * Caracteres que abren un pair (para verificar si hay que cerrar automáticamente)
 */
const OPENING_CHARS = new Set(Object.keys(AUTO_PAIRS));
const CLOSING_CHARS = new Set(Object.values(AUTO_PAIRS));

const MIN_EDITOR_LINES = 14;
const MAX_EDITOR_LINES = 22;
const EDITOR_LINE_HEIGHT_PX = 24; // leading-[1.5rem]
const EDITOR_VERTICAL_PADDING_PX = 32; // p-4

export function CodeEditor({
    value,
    onChange,
    fileName = 'solucion.py',
    placeholder = '# Escribe tu codigo aqui',
}: CodeEditorProps) {
    // Referencias a elementos del DOM
    const textareaRef = useRef<HTMLTextAreaElement>(null);
    const highlightRef = useRef<HTMLDivElement>(null);
    const lineNumbersRef = useRef<HTMLPreElement>(null);
    
    // Referencias para el historial
    const historyRef = useRef<{ value: string; cursor: number }[]>([{ value, cursor: 0 }]);
    const historyIndex = useRef<number>(0);
    const typingTimeout = useRef<ReturnType<typeof setTimeout> | null>(null);

    // Función para capturar el estado en el tiempo
    const saveState = useCallback((newValue: string, cursor: number, force = false) => {
        if (typingTimeout.current) clearTimeout(typingTimeout.current);

        const save = () => {
            // Si el usuario deshizo cambios y escribió algo nuevo, borramos el "futuro" alternativo
            const newHistory = historyRef.current.slice(0, historyIndex.current + 1);
            newHistory.push({ value: newValue, cursor });

            // Límite de 50 pasos para no saturar la memoria
            if (newHistory.length > 50) newHistory.shift();

            historyRef.current = newHistory;
            historyIndex.current = newHistory.length - 1;
        };

        if (force) {
            save(); // Guardado inmediato para atajos (Enter, Tab, etc.)
        } else {
            // Guardado agrupado: espera 500ms tras dejar de escribir
            typingTimeout.current = setTimeout(save, 500); 
        }
    }, []);

    const highlighted = useMemo(() => highlightPython(value), [value]);

    // Memoized: número de líneas
    const lineCount = useMemo(
        () => Math.max(value.split('\n').length, 1),
        [value],
    );

    // Memoized: texto de números de línea
    const lineNumbersText = useMemo(
        () => Array.from({ length: lineCount }, (_, i) => i + 1).join('\n'),
        [lineCount],
    );

    const visibleLineCount = useMemo(
        () => Math.min(Math.max(lineCount, MIN_EDITOR_LINES), MAX_EDITOR_LINES),
        [lineCount],
    );

    const editorHeight = useMemo(
        () =>
            visibleLineCount * EDITOR_LINE_HEIGHT_PX +
            EDITOR_VERTICAL_PADDING_PX,
        [visibleLineCount],
    );

    // Callback: sincronizar scroll entre textarea y highlight
    const handleScroll = useCallback(() => {
        const textarea = textareaRef.current;
        const highlight = highlightRef.current;
        const lineNumbers = lineNumbersRef.current;

        if (textarea && highlight) {
            highlight.scrollTop = textarea.scrollTop;
            highlight.scrollLeft = textarea.scrollLeft;
        }

        if (textarea && lineNumbers) {
            lineNumbers.scrollTop = textarea.scrollTop;
        }
    }, []);

    /**
     * Inserta texto en la posición actual del cursor
     */
    const insertTextAtCursor = useCallback(
        (newText: string, cursorOffset = 0) => {
            const textarea = textareaRef.current;

            if (!textarea) {
                return;
            }

            const start = textarea.selectionStart;
            const end = textarea.selectionEnd;
            const before = value.substring(0, start);
            const after = value.substring(end);

            const newValue = before + newText + after;
            onChange(newValue);

            const newCursorPos = start + cursorOffset;

            // ¡Forzamos el guardado en la historia porque es un atajo directo!
            saveState(newValue, newCursorPos, true);

            // Restaurar posición del cursor después del update
            requestAnimationFrame(() => {
                textarea.selectionStart = newCursorPos;
                textarea.selectionEnd = newCursorPos;
                textarea.focus();
            });
        },
        [value, onChange, saveState],
    );

    /**
     * Maneja combinaciones de teclas especiales
     */
    const handleKeyDown = useCallback(
        (e: React.KeyboardEvent<HTMLTextAreaElement>) => {
            const textarea = textareaRef.current;

            if (!textarea) {
                return;
            }

            const start = textarea.selectionStart;
            const end = textarea.selectionEnd;
            const key = e.key;
            const hasSelection = start !== end;
            
            // Deshacer (Ctrl+Z) y Rehacer (Ctrl+Y o Ctrl+Shift+Z)
            if (e.ctrlKey || e.metaKey) {
                if (key.toLowerCase() === 'z') {
                    e.preventDefault();
                    if (e.shiftKey) {
                        // Rehacer (Ctrl + Shift + Z)
                        if (historyIndex.current < historyRef.current.length - 1) {
                            historyIndex.current++;
                            const next = historyRef.current[historyIndex.current];
                            onChange(next.value); // No guardamos state aquí porque ya es un viaje en el tiempo
                            requestAnimationFrame(() => {
                                textarea.selectionStart = textarea.selectionEnd = next.cursor;
                            });
                        }
                    } else {
                        // Deshacer (Ctrl + Z)
                        if (historyIndex.current > 0) {
                            historyIndex.current--;
                            const prev = historyRef.current[historyIndex.current];
                            onChange(prev.value); // No guardamos state aquí
                            requestAnimationFrame(() => {
                                textarea.selectionStart = textarea.selectionEnd = prev.cursor;
                            });
                        }
                    }
                    return;
                }

                if (key.toLowerCase() === 'y') {
                    e.preventDefault();
                    // Rehacer (Ctrl + Y)
                    if (historyIndex.current < historyRef.current.length - 1) {
                        historyIndex.current++;
                        const next = historyRef.current[historyIndex.current];
                        onChange(next.value); // No guardamos state aquí
                        requestAnimationFrame(() => {
                            textarea.selectionStart = textarea.selectionEnd = next.cursor;
                        });
                    }
                    return;
                }
            }

            // Tab: Indentación simple o en bloque
            if (key === 'Tab') {
                e.preventDefault();

                if (hasSelection) {
                    // --- INDENTACIÓN EN BLOQUE (Múltiples líneas) ---
                    const lineStart = value.lastIndexOf('\n', start - 1) + 1;
                    const lineEnd = value.indexOf('\n', end);
                    const actualEnd = lineEnd === -1 ? value.length : lineEnd;
                    
                    const selectedLinesText = value.substring(lineStart, actualEnd);
                    const lines = selectedLinesText.split('\n');

                    let newSelectedText = '';
                    
                    if (e.shiftKey) {
                        // Shift+Tab: Quitar 4 espacios de cada línea
                        newSelectedText = lines.map(line => line.replace(/^[ ]{1,4}/, '')).join('\n');
                    } else {
                        // Tab: Agregar 4 espacios a cada línea
                        newSelectedText = lines.map(line => '    ' + line).join('\n');
                    }

                    const newValue = value.substring(0, lineStart) + newSelectedText + value.substring(actualEnd);
                    const newCursorPos = lineStart + newSelectedText.length;
                    
                    onChange(newValue);
                    saveState(newValue, newCursorPos, true);

                    // Mantener la selección cubriendo el nuevo bloque
                    requestAnimationFrame(() => {
                        textarea.selectionStart = lineStart;
                        textarea.selectionEnd = newCursorPos;
                    });
                } else {
                    // --- INDENTACIÓN SIMPLE (Sin selección) ---
                    if (e.shiftKey) {
                        // Dedent simple
                        const lineStart = value.lastIndexOf('\n', start - 1) + 1;
                        const currentLine = value.substring(lineStart, start);
                        const leadingSpaces = currentLine.match(/^\s{1,4}/)?.[0] || '';

                        if (leadingSpaces) {
                            const newValue = value.substring(0, lineStart) +
                                currentLine.substring(leadingSpaces.length) +
                                value.substring(start);
                            const newCursorPos = start - leadingSpaces.length;

                            onChange(newValue);
                            saveState(newValue, newCursorPos, true);

                            requestAnimationFrame(() => {
                                textarea.selectionStart = newCursorPos;
                                textarea.selectionEnd = newCursorPos;
                            });
                        }
                    } else {
                        // Insertar 4 espacios
                        insertTextAtCursor('    ', 4);
                    }
                }
                return;
            }

            // Auto-pairs: insertar apertura + cierre
            if (
                OPENING_CHARS.has(key) &&
                !e.ctrlKey &&
                !e.metaKey &&
                !e.altKey
            ) {
                e.preventDefault();

                if (hasSelection) {
                    // Wrapping: rodear selección con el pair
                    const selected = value.substring(start, end);
                    insertTextAtCursor(key + selected + AUTO_PAIRS[key], 1);
                } else {
                    // Solo insertar pair
                    insertTextAtCursor(key + AUTO_PAIRS[key], 1);
                }

                return;
            }
            
            // Ctrl + / (o Cmd + / en Mac): Comentar/Descomentar líneas
            if (key === '/' && (e.ctrlKey || e.metaKey)) {
                e.preventDefault();

                const lineStart = value.lastIndexOf('\n', start - 1) + 1;
                const lineEnd = value.indexOf('\n', end);
                const actualEnd = lineEnd === -1 ? value.length : lineEnd;
                
                const selectedLinesText = value.substring(lineStart, actualEnd);
                const lines = selectedLinesText.split('\n');

                // Verificamos si TODAS las líneas seleccionadas ya están comentadas
                const allCommented = lines.every(line => {
                    const trimmed = line.trimStart();
                    return trimmed === '' || trimmed.startsWith('#');
                });

                const newSelectedText = lines.map(line => {
                    if (line.trim() === '') return line; // Ignorar líneas vacías
                    
                    if (allCommented) {
                        // Descomentar: Quitar el primer '#' y un espacio opcional
                        return line.replace(/(^\s*)#\s?/, '$1');
                    } else {
                        // Comentar: Agregar '# ' manteniendo la indentación
                        return line.replace(/(^\s*)/, '$1# ');
                    }
                }).join('\n');

                const newValue = value.substring(0, lineStart) + newSelectedText + value.substring(actualEnd);
                const newCursorPos = lineStart + newSelectedText.length;

                onChange(newValue);
                saveState(newValue, newCursorPos, true);

                requestAnimationFrame(() => {
                    textarea.selectionStart = lineStart;
                    textarea.selectionEnd = newCursorPos;
                });
                
                return;
            }

            // Backspace: eliminar pair completo o hacer auto-dedent inteligente
            if (key === 'Backspace' && !hasSelection) {
                const prevChar = value[start - 1];
                const nextChar = value[start];

                // 1. Eliminar auto-pair completo si están juntos (ej. "")
                if (
                    prevChar &&
                    CLOSING_CHARS.has(nextChar) &&
                    AUTO_PAIRS[prevChar] === nextChar
                ) {
                    e.preventDefault();
                    const newValue = value.substring(0, start - 1) + value.substring(start + 1);
                    const newCursorPos = start - 1;

                    onChange(newValue);
                    saveState(newValue, newCursorPos, true);

                    requestAnimationFrame(() => {
                        textarea.selectionStart = newCursorPos;
                        textarea.selectionEnd = newCursorPos;
                    });
                    return;
                }

                // 2. Smart Dedent: Borrar nivel de indentación de golpe
                const lineStart = value.lastIndexOf('\n', start - 1) + 1;
                const textBeforeCursorOnLine = value.substring(lineStart, start);

                // Verificamos si a la izquierda del cursor *solo* hay espacios en blanco
                if (textBeforeCursorOnLine.length > 0 && /^\s+$/.test(textBeforeCursorOnLine)) {
                    e.preventDefault();

                    // Calculamos cuántos espacios borrar para alinearnos a múltiplos de 4.
                    const remainder = textBeforeCursorOnLine.length % 4;
                    const spacesToDelete = remainder === 0 ? 4 : remainder;

                    const newValue = value.substring(0, start - spacesToDelete) + value.substring(end);
                    const newCursorPos = start - spacesToDelete;

                    onChange(newValue);
                    saveState(newValue, newCursorPos, true);

                    requestAnimationFrame(() => {
                        textarea.selectionStart = newCursorPos;
                        textarea.selectionEnd = newCursorPos;
                    });
                    return;
                }
            }

            // Enter: auto-indent inteligente y manejo de comentarios
            if (key === 'Enter') {
                e.preventDefault(); // Prevenimos SIEMPRE el salto nativo

                const lineStart = value.lastIndexOf('\n', start - 1) + 1;
                const currentLine = value.substring(lineStart, start);
                
                // Extraemos la indentación exacta de la línea actual
                const currentIndent = (currentLine.match(/^\s*/) || [''])[0];
                const trimmedLine = currentLine.trimStart();

                // 1. Lógica de continuación de comentarios
                if (trimmedLine.startsWith('#')) {
                    // Si el usuario da Enter en una línea que SOLO tiene el "#" (quiere salir del comentario)
                    if (trimmedLine === '#' || trimmedLine === '# ') {
                        // Borramos el '#' y dejamos solo la indentación normal
                        const newValue = value.substring(0, lineStart) + currentIndent + value.substring(end);
                        const newCursorPos = lineStart + currentIndent.length;

                        onChange(newValue);
                        saveState(newValue, newCursorPos, true);

                        requestAnimationFrame(() => {
                            textarea.selectionStart = newCursorPos;
                            textarea.selectionEnd = newCursorPos;
                        });
                        return;
                    }
                    
                    // Si hay texto, continuamos el comentario en la nueva línea
                    const commentPrefix = trimmedLine.startsWith('# ') ? '# ' : '#';
                    insertTextAtCursor(
                        '\n' + currentIndent + commentPrefix,
                        currentIndent.length + commentPrefix.length + 1
                    );
                    return;
                }

                // 2. Lógica de indentación por sintaxis de Python (los dos puntos)
                if (currentLine.trimEnd().endsWith(':')) {
                    insertTextAtCursor(
                        '\n' + currentIndent + '    ',
                        currentIndent.length + 5, // +1 por el \n, +4 por los espacios
                    );
                } else {
                    // 3. Salto normal: heredamos la indentación tal cual
                    insertTextAtCursor(
                        '\n' + currentIndent,
                        currentIndent.length + 1, // +1 por el \n
                    );
                }

                return;
            }
        },
        [value, onChange, insertTextAtCursor, saveState],
    );

    /**
     * Callback: actualizar valor cuando el usuario escribe
     */
    const handleChange = useCallback(
        (e: React.ChangeEvent<HTMLTextAreaElement>) => {
            onChange(e.target.value);
            saveState(e.target.value, e.target.selectionStart);
        },
        [onChange, saveState],
    );

    return (
        <div className="flex flex-col">
            {/* Barra de pestaña */}
            <div className="flex items-center gap-2 rounded-t-lg bg-secondary px-3 py-2 text-xs font-medium text-secondary-foreground">
                <span className="font-mono text-base font-bold">&lt;/&gt;</span>
                <span>{fileName}</span>
            </div>

            {/* Shell del editor */}
            <div
                className="flex min-h-[320px] overflow-hidden rounded-b-lg border border-[var(--color-border)] bg-[var(--color-editor-shell,#F8F4F4)]"
                style={{
                    height: `${editorHeight}px`,
                    maxHeight: `${MAX_EDITOR_LINES * EDITOR_LINE_HEIGHT_PX + EDITOR_VERTICAL_PADDING_PX}px`,
                }}
            >
                {/* Números de línea */}
                <pre
                    ref={lineNumbersRef}
                    className="max-w-[3.5rem] min-w-[2.5rem] flex-shrink-0 overflow-hidden border-r border-[var(--color-border)] bg-[var(--color-editor-gutter,#F0ECEC)] py-4 pr-[0.6rem] pl-2 text-right font-mono text-xs leading-[1.5rem] text-muted-foreground select-none"
                    aria-hidden="true"
                >
                    {lineNumbersText}
                </pre>

                {/* Área del editor */}
                <div className="relative flex-1 overflow-hidden">
                    {/* Capa de highlight -visible detrás del textarea */}
                    <div
                        ref={highlightRef}
                        className="pointer-events-none absolute inset-0 overflow-auto p-4 font-mono text-xs leading-[1.5rem] break-words whitespace-pre-wrap"
                        aria-hidden="true"
                        // Safe: el highlight solo contiene caracteres escapados del código fuente
                        dangerouslySetInnerHTML={{ __html: highlighted || ' ' }}
                    />

                    {/* Textarea - texto transparente para ver highlight */}
                    <textarea
                        ref={textareaRef}
                        value={value}
                        onChange={handleChange}
                        onKeyDown={handleKeyDown}
                        onScroll={handleScroll}
                        rows={MIN_EDITOR_LINES}
                        placeholder={placeholder}
                        aria-label="Python code editor"
                        spellCheck={false}
                        className="absolute inset-0 h-full w-full resize-none overflow-y-auto border-0 bg-transparent p-4 font-mono text-xs leading-[1.5rem] break-words whitespace-pre-wrap text-transparent caret-[#8C3D3D] outline-none placeholder:text-[var(--color-text-subtle,#aaa)]"
                    />
                </div>
            </div>
        </div>
    );
}