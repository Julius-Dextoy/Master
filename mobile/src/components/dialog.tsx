import type { PropsWithChildren } from 'react';
import { KeyboardAvoidingView, Modal, Platform, ScrollView, StyleSheet, Text, View } from 'react-native';

import { GreenButton } from '@/components/controls';
import { colors } from '@/theme';

type Props = PropsWithChildren<{
  title: string;
  visible: boolean;
  message?: string;
  error?: string;
  onCancel: () => void;
  cancelLabel?: string;
  onConfirm?: () => void;
  confirmLabel?: string;
  /** Blocks the buttons while the server answers. */
  isBusy?: boolean;
}>;

type BoxProps = Omit<Props, 'visible'>;

function DialogBox({
  title,
  message,
  error,
  onCancel,
  cancelLabel = 'Cancel',
  onConfirm,
  confirmLabel = 'Proceed',
  isBusy = false,
  children,
}: BoxProps) {
  return (
    <KeyboardAvoidingView style={styles.shade} behavior={Platform.OS === 'ios' ? 'padding' : undefined}>
      <View style={styles.box}>
        <Text style={styles.title} accessibilityRole="header">
          {title}
        </Text>
        <ScrollView contentContainerStyle={styles.body} keyboardShouldPersistTaps="handled">
          {message ? <Text style={styles.message}>{message}</Text> : null}
          {children}
          {error ? (
            <Text accessibilityRole="alert" style={styles.error}>
              {error}
            </Text>
          ) : null}
          <View style={styles.buttons}>
            <GreenButton label={cancelLabel} onPress={onCancel} disabled={isBusy} />
            {onConfirm ? <GreenButton label={isBusy ? 'Please wait…' : confirmLabel} onPress={onConfirm} disabled={isBusy} /> : null}
          </View>
        </ScrollView>
      </View>
    </KeyboardAvoidingView>
  );
}

/** The green-titled popup of the Payment Review and Add Payment prototypes. */
export function Dialog({ visible, ...box }: Props) {
  return (
    <Modal visible={visible} transparent animationType="fade" onRequestClose={() => (box.isBusy ? undefined : box.onCancel())}>
      <DialogBox {...box} />
    </Modal>
  );
}

/** The same popup as a plain layer, for use inside an open Modal: iOS cannot open one Modal while another is closing. */
export function DialogLayer(box: BoxProps) {
  return (
    <View accessibilityViewIsModal style={StyleSheet.absoluteFill}>
      <DialogBox {...box} />
    </View>
  );
}

/** App-wide message. */
export function MessageLayer({ message, onClose }: { message: string; onClose: () => void }) {
  return <DialogLayer title="Lian Keona" message={message} onCancel={onClose} cancelLabel="OK" />;
}

const styles = StyleSheet.create({
  shade: { flex: 1, justifyContent: 'center', padding: 20, backgroundColor: 'rgba(0, 0, 0, 0.45)' },
  box: {
    width: '100%',
    maxWidth: 440,
    maxHeight: '90%',
    alignSelf: 'center',
    borderWidth: 1,
    borderColor: colors.line,
    backgroundColor: colors.white,
  },
  title: {
    paddingHorizontal: 16,
    paddingVertical: 20,
    borderBottomWidth: 1,
    borderColor: colors.line,
    backgroundColor: colors.green,
    color: colors.yellow,
    fontSize: 18,
    fontWeight: '700',
  },
  body: { padding: 24 },
  message: { color: colors.text, fontSize: 16, lineHeight: 23 },
  error: { color: colors.danger, fontSize: 15 },
  buttons: { flexDirection: 'row', justifyContent: 'flex-end', gap: 10, marginTop: 32 },
});
