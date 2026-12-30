import { useState } from 'react';
import { Modal, Pressable, ScrollView, StyleSheet, Text, TextInput, type TextInputProps, View } from 'react-native';

import { Icon } from '@/components/icon';
import { colors } from '@/theme';

type ButtonProps = { label: string; onPress: () => void; small?: boolean; disabled?: boolean };

export function GreenButton({ label, onPress, small = false, disabled = false }: ButtonProps) {
  return (
    <Pressable
      accessibilityRole="button"
      onPress={onPress}
      disabled={disabled}
      hitSlop={small ? 8 : 0}
      style={({ pressed }) => [styles.button, small && styles.buttonSmall, (pressed || disabled) && styles.pressed]}
    >
      <Text style={[styles.buttonText, small && styles.buttonTextSmall]}>{label}</Text>
    </Pressable>
  );
}

export function RedLink({ label, name, onPress }: { label: string; name: string; onPress: () => void }) {
  return (
    <Pressable accessibilityRole="button" accessibilityLabel={`${label} ${name}`} onPress={onPress} hitSlop={12}>
      <Text style={styles.link}>{label}</Text>
    </Pressable>
  );
}

/** The eye button that shows or hides a typed password. */
export function PasswordToggle({ isShown, onToggle }: { isShown: boolean; onToggle: () => void }) {
  return (
    <Pressable
      accessibilityRole="button"
      accessibilityLabel={isShown ? 'Hide password' : 'Show password'}
      onPress={onToggle}
      hitSlop={6}
      style={styles.passwordToggle}
    >
      <Icon name={isShown ? 'eyeOff' : 'eye'} size={24} color={colors.greenDark} />
    </Pressable>
  );
}

export function PasswordField({ label, ...input }: { label: string } & TextInputProps) {
  const [isShown, setIsShown] = useState(false);

  return (
    <View style={styles.field}>
      <Text style={styles.label}>{label}</Text>
      <View>
        <TextInput
          accessibilityLabel={label}
          autoCapitalize="none"
          autoCorrect={false}
          {...input}
          secureTextEntry={!isShown}
          style={[styles.input, styles.passwordInput]}
        />
        <View style={styles.passwordEnd}>
          <PasswordToggle isShown={isShown} onToggle={() => setIsShown(!isShown)} />
        </View>
      </View>
    </View>
  );
}

export function Field({ label, compact = false, ...input }: { label: string; compact?: boolean } & TextInputProps) {
  return (
    <View style={styles.field}>
      <Text style={compact ? styles.compactLabel : styles.label}>{label}</Text>
      <TextInput
        accessibilityLabel={label}
        {...input}
        style={[compact ? styles.compactInput : styles.input, input.multiline && styles.multiline]}
      />
    </View>
  );
}

type SelectProps = {
  label: string;
  value: string | null;
  placeholder?: string;
  options: string[];
  onChange: (value: string) => void;
  compact?: boolean;
};

export function Select({ label, value, placeholder = '', options, onChange, compact = false }: SelectProps) {
  const [isOpen, setIsOpen] = useState(false);

  return (
    <View style={styles.field}>
      <Text style={compact ? styles.compactLabel : styles.label}>{label}</Text>
      <Pressable
        accessibilityRole="button"
        accessibilityLabel={`${label}: ${value ?? placeholder}`}
        onPress={() => setIsOpen(true)}
        style={[compact ? styles.compactInput : styles.input, styles.select]}
      >
        <Text style={styles.selectText}>{value ?? placeholder}</Text>
        <Icon name="chevron" size={20} color={compact ? colors.greenDark : colors.text} />
      </Pressable>
      <OptionList
        visible={isOpen}
        title={label.replace(' *', '')}
        options={options}
        selected={value}
        onClose={() => setIsOpen(false)}
        onSelect={onChange}
      />
    </View>
  );
}

type OptionListProps = {
  visible: boolean;
  title: string;
  options: string[];
  selected: string | null;
  onClose: () => void;
  onSelect: (value: string) => void;
};

export function OptionList({ visible, title, options, selected, onClose, onSelect }: OptionListProps) {
  return (
    <Modal visible={visible} transparent animationType="fade" onRequestClose={onClose}>
      <View style={styles.shade}>
        <Pressable accessibilityLabel="Close list" style={StyleSheet.absoluteFill} onPress={onClose} />
        <View style={styles.list}>
          <Text style={styles.listTitle}>{title}</Text>
          <ScrollView style={styles.options}>
            {options.map((option) => (
              <Pressable
                key={option}
                accessibilityRole="button"
                aria-selected={option === selected}
                onPress={() => {
                  onSelect(option);
                  onClose();
                }}
                style={[styles.option, option === selected && styles.optionSelected]}
              >
                <Text style={styles.optionText}>{option}</Text>
              </Pressable>
            ))}
          </ScrollView>
        </View>
      </View>
    </Modal>
  );
}

const styles = StyleSheet.create({
  button: {
    alignItems: 'center',
    justifyContent: 'center',
    minWidth: 116,
    minHeight: 46,
    paddingHorizontal: 14,
    borderWidth: 1,
    borderColor: colors.greenDark,
    borderRadius: 7,
    backgroundColor: colors.green,
  },
  buttonSmall: { minWidth: 76, minHeight: 28, paddingHorizontal: 8, borderRadius: 4 },
  buttonText: { color: colors.yellow, fontSize: 17, fontWeight: '700' },
  buttonTextSmall: { fontSize: 16 },
  pressed: { opacity: 0.7 },
  link: { color: colors.red, fontSize: 16, textDecorationLine: 'underline' },
  field: { marginBottom: 14 },
  label: { marginBottom: 4, marginLeft: 6, color: colors.text, fontSize: 16 },
  input: {
    minHeight: 46,
    paddingHorizontal: 12,
    borderWidth: 1.5,
    borderColor: colors.line,
    borderRadius: 7,
    backgroundColor: colors.white,
    color: colors.text,
    fontSize: 16,
  },
  passwordInput: { paddingRight: 48 },
  passwordEnd: { position: 'absolute', top: 0, right: 6, bottom: 0, justifyContent: 'center' },
  passwordToggle: { alignItems: 'center', justifyContent: 'center', width: 36, height: 36 },
  compactLabel: { marginBottom: 4, color: colors.greenDark, fontSize: 14, fontWeight: '700' },
  compactInput: {
    minHeight: 42,
    paddingHorizontal: 10,
    borderWidth: 1,
    borderColor: colors.field,
    borderRadius: 5,
    backgroundColor: colors.white,
    color: colors.text,
    fontSize: 15,
  },
  multiline: { minHeight: 90, paddingVertical: 10, textAlignVertical: 'top' },
  select: { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between' },
  selectText: { flex: 1, color: colors.text, fontSize: 16 },
  shade: { flex: 1, alignItems: 'center', justifyContent: 'center', padding: 24, backgroundColor: 'rgba(0, 0, 0, 0.45)' },
  list: { width: '100%', maxWidth: 360, borderWidth: 1, borderColor: colors.line, backgroundColor: colors.white },
  options: { maxHeight: 380 },
  listTitle: { padding: 14, backgroundColor: colors.green, color: colors.yellow, fontSize: 17, fontWeight: '700' },
  option: { minHeight: 48, justifyContent: 'center', paddingHorizontal: 16, borderBottomWidth: 1, borderColor: '#DDDDDD' },
  optionSelected: { backgroundColor: colors.tableHead },
  optionText: { color: colors.text, fontSize: 16 },
});
